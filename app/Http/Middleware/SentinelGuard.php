<?php

namespace App\Http\Middleware;

use App\Models\License;
use App\Services\FraudService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SentinelGuard
{
    public function __construct(protected FraudService $fraudService)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $licenseKey = $request->header('X-License-Key') ?: $request->input('license_key');
        $apiSecret = $request->header('X-API-Secret') ?: $request->input('api_secret');
        $hwid = $request->header('X-Hardware-ID');
        $domain = $request->getHost();
        $ip = $request->ip();

        if (!$licenseKey || !$apiSecret) {
            $this->fraudService->logAnonymousBreach($ip, $domain, $request->headers->all());
            return response()->json(['error' => 'Unauthorized: Missing credentials'], 401);
        }

        // The middleware receives LIC-, but the model accessor/mutator works with GSMS- internally.
        // If we query with LIC-, it might fail if stored as GSMS-.
        // Let's normalize it to GSMS- for the query.
        $normalizedKey = str_starts_with($licenseKey, 'LIC-') ? str_replace('LIC-', 'GSMS-', $licenseKey) : $licenseKey;

        $license = License::where('license_key', $normalizedKey)
            ->where('api_secret', $apiSecret)
            ->first();

        if (!$license) {
            $this->fraudService->logAnonymousBreach($ip, $domain, $request->headers->all(), $licenseKey);
            return response()->json(['error' => 'Unauthorized: Invalid credentials'], 401);
        }

        if (!$license->is_active) {
            return response()->json(['error' => 'Unauthorized: License suspended or inactive'], 401);
        }

        // Quad-Lock Check (Domain, IP, API Secret, License Key) + HWID
        $mismatches = [];

        if ($license->domain_lock && $license->domain_lock !== $domain) {
            $mismatches[] = 'domain';
        }

        if ($license->ip_lock && $license->ip_lock !== $ip) {
            $mismatches[] = 'ip';
        }

        if ($license->hwid_lock && $license->hwid_lock !== $hwid) {
            $mismatches[] = 'hwid';
        }

        if (!empty($mismatches)) {
            $this->fraudService->reportBreach($license, $ip, $domain, $request->headers->all());

            // Check if license was just suspended by FraudService (3 strikes)
            if (!$license->refresh()->is_active) {
                return response()->json(['error' => 'Unauthorized: Origin mismatch detected. License AUTO-TERMINATED.'], 401);
            }

            return response()->json(['error' => 'Unauthorized: Origin mismatch detected. Warning: ' . (3 - $license->mismatch_count) . ' strikes remaining.'], 401);
        }

        // Reset mismatch count on successful validation
        if ($license->mismatch_count > 0) {
            $license->update(['mismatch_count' => 0]);
        }

        return $next($request);
    }
}
