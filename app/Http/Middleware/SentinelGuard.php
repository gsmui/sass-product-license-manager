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

        // Support for X-API-Secret header OR Bearer Token
        $apiSecret = $request->header('X-API-Secret') ?: $request->input('api_secret');
        if (!$apiSecret && $request->bearerToken()) {
            $apiSecret = $request->bearerToken();
        }

        $domain = $request->getHost();
        $ip = $request->ip();
        $hwid = $request->header('X-Hardware-ID');

        if (!$licenseKey || !$apiSecret) {
            return response()->json(['error' => 'Unauthorized: Missing credentials'], 401);
        }

        $license = License::where('license_key', $licenseKey)
            ->where('api_secret', $apiSecret)
            ->first();

        if (!$license || !$license->is_active) {
            // Even for invalid/inactive, we log the attempt as a potential breach if credentials were provided
            $this->fraudService->reportBreach($license ?? null, $ip, $domain, $request->headers->all(), $hwid);
            return response()->json(['error' => 'Unauthorized: Invalid or inactive license'], 401);
        }

        // Quad-Lock + HWID Check (5-Point Validation)
        $mismatch = false;
        if ($license->domain_lock && $license->domain_lock !== $domain) $mismatch = true;
        if ($license->ip_lock && $license->ip_lock !== $ip) $mismatch = true;
        if ($license->hwid_lock && $license->hwid_lock !== $hwid) $mismatch = true;

        if ($mismatch) {
            $this->fraudService->reportBreach($license, $ip, $domain, $request->headers->all(), $hwid);

            if (!$license->fresh()->is_active) {
                return response()->json(['error' => 'Unauthorized: Origin mismatch detected. License suspended.'], 401);
            }

            return response()->json([
                'error' => 'Unauthorized: Origin mismatch detected.',
                'strike' => $license->fresh()->mismatch_count . '/3'
            ], 401);
        }

        // Reset mismatch count on successful match
        if ($license->mismatch_count > 0) {
            $license->update(['mismatch_count' => 0]);
        }

        return $next($request);
    }
}
