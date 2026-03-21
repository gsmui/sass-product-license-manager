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
        $domain = $request->header('Origin') ?: $request->getHost();
        $ip = $request->ip();
        $hwid = $request->header('X-Hardware-ID'); // Server Serial / MAC Address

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

        // Quad-Lock Check + Optional HWID
        $domainMismatch = $license->domain_lock && $license->domain_lock !== $domain;
        $ipMismatch = $license->ip_lock && $license->ip_lock !== $ip;
        $hwidMismatch = $license->hwid_lock && $hwid && $license->hwid_lock !== $hwid;

        if ($domainMismatch || $ipMismatch || $hwidMismatch) {
            $this->fraudService->reportBreach($license, $ip, $domain, $request->headers->all());

            return response()->json([
                'error' => 'Unauthorized: Origin mismatch detected. License suspended.',
                'code' => 'ERR_BREACH_DETECTED'
            ], 401);
        }

        return $next($request);
    }
}
