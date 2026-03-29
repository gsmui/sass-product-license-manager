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
        // Tier 1 & 2: License Key and API Secret (raw or Bearer)
        $licenseKey = $request->header('X-License-Key') ?: $request->input('license_key');
        $apiSecret = $request->header('X-API-Secret') ?: $request->input('api_secret');

        // Support Authorization: Bearer <API_SECRET>
        if (!$apiSecret && $request->bearerToken()) {
            $apiSecret = $request->bearerToken();
        }

        if (!$licenseKey || !$apiSecret) {
            return response()->json(['error' => 'Unauthorized: Missing credentials'], 401);
        }

        // Support GSMS- prefix displayed in UI
        $searchKey = str_replace('GSMS-', 'LIC-', $licenseKey);

        // Tier 3 & 4: Domain and IP pinning
        $domain = $request->getHost();
        $ip = $request->ip();
        $hwid = $request->header('X-Hardware-ID');

        // Find active license
        $license = License::where('license_key', $searchKey)
            ->where('api_secret', $apiSecret)
            ->where('is_active', true)
            ->first();

        if (!$license) {
            return response()->json(['error' => 'Unauthorized: Invalid or inactive license'], 401);
        }

        // 4-Tier Validation (Domain, License, Secret, IP) + Optional HWID
        $mismatches = [];

        if ($license->domain_lock && $license->domain_lock !== $domain) {
            $mismatches['domain'] = $domain;
        }

        if ($license->ip_lock && $license->ip_lock !== $ip) {
            $mismatches['ip'] = $ip;
        }

        if ($license->hwid_lock && $hwid && $license->hwid_lock !== $hwid) {
            $mismatches['hwid'] = $hwid;
        }

        if (!empty($mismatches)) {
            $this->fraudService->reportIncident($license, $ip, $domain, $request->headers->all(), $mismatches);
            return response()->json(['error' => 'Unauthorized: Security mismatch detected.'], 401);
        }

        return $next($request);
    }
}
