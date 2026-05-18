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

        // Support both X-API-Secret header and Bearer token
        $apiSecret = $request->header('X-API-Secret')
            ?: ($request->bearerToken() ?: $request->input('api_secret'));

        $hwid = $request->header('X-Hardware-ID');
        $domain = $request->getHost();
        $ip = $request->ip();

        if (!$licenseKey || !$apiSecret) {
            // Even if credentials are missing, we might want to log this as a potential breach attempt
            // but for now, let's just return 401 as per standard.
            return response()->json(['error' => 'Unauthorized: Missing credentials'], 401);
        }

        // We use the 'GSMS-' prefix for querying the database as per instructions.
        // The License model's attribute setter handles the LIC- to GSMS- conversion if we were creating/updating,
        // but for querying we should be explicit or rely on the same logic.
        $dbLicenseKey = str_replace('LIC-', 'GSMS-', $licenseKey);

        $license = License::where('license_key', $dbLicenseKey)
            ->where('api_secret', $apiSecret)
            ->where('is_active', true)
            ->first();

        if (!$license) {
            return response()->json(['error' => 'Unauthorized: Invalid or inactive license'], 401);
        }

        // 5-Point Validation Check: Domain, IP, HWID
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

            return response()->json(['error' => 'Unauthorized: Security mismatch detected. License suspended.'], 401);
        }

        return $next($request);
    }
}
