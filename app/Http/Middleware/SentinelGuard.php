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

        $license = License::where('license_key', $licenseKey)
            ->where('api_secret', $apiSecret)
            ->where('is_active', true)
            ->first();

        if (!$license) {
            return response()->json(['error' => 'Unauthorized: Invalid or inactive license'], 401);
        }

        // 4-Tier Security Check + Optional HWID
        $mismatch = false;

        if ($license->domain_lock && $license->domain_lock !== $domain) $mismatch = true;
        if ($license->ip_lock && $license->ip_lock !== $ip) $mismatch = true;

        // Optional Hardware Fingerprinting
        if ($license->hwid_lock && $license->hwid_lock !== $hwid) $mismatch = true;

        if ($mismatch) {
            $this->fraudService->reportBreach($license, $ip, $domain, $request->headers->all());

            return response()->json([
                'error' => 'Unauthorized: Security tier mismatch detected. License suspended.',
                'tier_breach' => true
            ], 401);
        }

        return $next($request);
    }
}
