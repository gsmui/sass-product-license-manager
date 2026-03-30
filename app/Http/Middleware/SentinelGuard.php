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
            return response()->json(['error' => 'Unauthorized: Missing credentials'], 401);
        }

        $dbKey = str_replace('LIC-', 'GSMS-', $licenseKey);

        $license = License::where('license_key', $dbKey)
            ->where('api_secret', $apiSecret)
            ->where('is_active', true)
            ->first();

        if (!$license) {
            return response()->json(['error' => 'Unauthorized: Invalid or inactive license'], 401);
        }

        // Quad-Lock Check (5-Point Validation)
        $mismatch = false;
        if (($license->domain_lock && $license->domain_lock !== $domain) ||
            ($license->ip_lock && $license->ip_lock !== $ip) ||
            ($license->hwid_lock && $license->hwid_lock !== $hwid)) {
            $mismatch = true;
        }

        if ($mismatch) {
            $this->fraudService->reportBreach($license, $ip, $domain, $request->headers->all());

            if (!$license->fresh()->is_active) {
                return response()->json(['error' => 'Unauthorized: Origin mismatch detected. License suspended.'], 401);
            }

            return response()->json(['error' => 'Unauthorized: Origin mismatch detected. Strike ' . $license->mismatch_count . '/3.'], 401);
        }

        return $next($request);
    }
}
