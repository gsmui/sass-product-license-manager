<?php

namespace App\Http\Middleware;

use App\Models\License;
use App\Services\FraudService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;

class SentinelGuard
{
    public function __construct(protected FraudService $fraudService)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $licenseKey = $request->header('X-License-Key') ?: $request->input('license_key');
        $apiSecret = $request->header('X-API-Secret') ?: $request->input('api_secret');

        // Support for Bearer token as API Secret
        if (!$apiSecret && $request->bearerToken()) {
            $apiSecret = $request->bearerToken();
        }

        $hwid = $request->header('X-Hardware-ID');
        $domain = $request->getHost();
        $ip = $request->ip();

        if (!$licenseKey || !$apiSecret) {
            return response()->json(['error' => 'Unauthorized: Missing credentials'], 401);
        }

        // Standardize the key for querying (GSMS- to LIC-)
        $queryKey = str_starts_with($licenseKey, 'GSMS-') ? str_replace('GSMS-', 'LIC-', $licenseKey) : $licenseKey;
        // Standardize the secret
        $querySecret = str_starts_with($apiSecret, 'SEC-') ? $apiSecret : 'SEC-' . strtoupper($apiSecret);

        $license = License::where('license_key', $queryKey)
            ->where('api_secret', $querySecret)
            ->where('is_active', true)
            ->first();

        if (!$license) {
            return response()->json(['error' => 'Unauthorized: Invalid or inactive license'], 401);
        }

        // Quad-Lock + HWID Check
        $mismatch = false;

        if (($license->domain_lock && $license->domain_lock !== $domain) ||
            ($license->ip_lock && $license->ip_lock !== $ip) ||
            ($license->hwid_lock && $license->hwid_lock !== $hwid)) {
            $mismatch = true;
        }

        if ($mismatch) {
            $license->increment('mismatch_count');

            if ($license->mismatch_count >= 3) {
                $this->fraudService->reportBreach($license, $ip, $domain, $request->headers->all());
                return response()->json(['error' => 'Unauthorized: 3-strike mismatch detected. License suspended.'], 401);
            }

            return response()->json(['error' => 'Unauthorized: Security mismatch detected. Strike ' . $license->mismatch_count . '/3'], 401);
        }

        // Reset mismatch count on successful validation
        if ($license->mismatch_count > 0) {
            $license->update(['mismatch_count' => 0]);
        }

        return $next($request);
    }
}
