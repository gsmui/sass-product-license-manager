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

        // Log breach even for missing credentials as per memory directive
        if (!$licenseKey || !$apiSecret) {
            $this->fraudService->reportBreach(null, $ip, $domain, $request->headers->all());
            return response()->json(['error' => 'Unauthorized: Missing credentials'], 401);
        }

        /**
         * Memory Directive: The 'SentinelGuard' middleware accepts 'LIC-' prefixed license keys in headers
         * but queries the database using a 'GSMS-' prefix to account for the simulated Property Hook accessor.
         */
        $dbLicenseKey = str_replace('LIC-', 'GSMS-', $licenseKey);

        $license = License::where('license_key', $dbLicenseKey)
            ->where('api_secret', $apiSecret)
            ->first();

        if (!$license) {
            $this->fraudService->reportBreach(null, $ip, $domain, $request->headers->all());
            return response()->json(['error' => 'Unauthorized: Invalid or inactive license'], 401);
        }

        if (!$license->is_active) {
             return response()->json(['error' => 'Unauthorized: Invalid or inactive license'], 401);
        }

        // Quad-Lock Check (Domain, License, API Secret, IP) + Optional HWID
        $mismatch = false;
        if ($license->domain_lock && $license->domain_lock !== $domain) {
            $mismatch = true;
        }
        if ($license->ip_lock && $license->ip_lock !== $ip) {
            $mismatch = true;
        }
        if ($license->hwid_lock && $license->hwid_lock !== $hwid) {
            $mismatch = true;
        }

        if ($mismatch) {
            $this->fraudService->reportBreach($license, $ip, $domain, $request->headers->all());
            return response()->json(['error' => 'Unauthorized: Origin mismatch detected. License suspended.'], 401);
        }

        return $next($request);
    }
}
