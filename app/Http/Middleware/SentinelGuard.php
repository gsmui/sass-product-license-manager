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

        // Supporting Bearer tokens as per memory
        if (!$apiSecret && $request->bearerToken()) {
            $apiSecret = $request->bearerToken();
        }

        $domain = $request->getHost();
        $ip = $request->ip();
        $hwid = $request->header('X-Hardware-ID');

        if (!$licenseKey || !$apiSecret) {
            return response()->json(['error' => 'Unauthorized: Missing credentials'], 401);
        }

        // Search with GSMS- prefix if it starts with LIC- (Property Hook parity)
        $dbKey = str_starts_with($licenseKey, 'LIC-') ? str_replace('LIC-', 'GSMS-', $licenseKey) : $licenseKey;

        $license = License::where('license_key', $dbKey)
            ->where('api_secret', $apiSecret)
            ->where('is_active', true)
            ->first();

        if (!$license) {
            // Log failed attempt with missing/invalid license (if licenseKey exists)
            if ($licenseKey) {
                $this->fraudService->reportBreach(null, $ip, $domain, $request->headers->all());
            }
            return response()->json(['error' => 'Unauthorized: Invalid or inactive license'], 401);
        }

        // Quad-Lock Check: Domain, IP, License Key (prefix match), API Secret, and HWID (if set)
        $mismatch = ($license->domain_lock && $license->domain_lock !== $domain) ||
                    ($license->ip_lock && $license->ip_lock !== $ip) ||
                    ($license->hwid_lock && $license->hwid_lock !== $hwid);

        if ($mismatch) {
            $this->fraudService->reportBreach($license, $ip, $domain, $request->headers->all());

            return response()->json(['error' => 'Unauthorized: Origin mismatch detected. License suspended.'], 401);
        }

        return $next($request);
    }
}
