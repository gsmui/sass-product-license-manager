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
        $apiSecret = $request->header('X-API-Secret') ?: ($request->bearerToken() ?: $request->input('api_secret'));
        $domain = $request->header('Origin') ?: ($request->header('Host') ?: $request->getHost());
        $ip = $request->ip();

        if (!$licenseKey || !$apiSecret) {
            return response()->json(['error' => 'Unauthorized: Missing credentials'], 401);
        }

        // We use raw values for database lookup as accessors might transform them for display
        $license = License::where('license_key', $licenseKey)
            ->where('api_secret', $apiSecret)
            ->where('is_active', true)
            ->first();

        if (!$license) {
            // Even if license not found, log attempt if we have something that looks like a license key
            if ($licenseKey) {
                // Log failed attempt without license object if necessary,
                // but fraudService->reportBreach needs a License model.
            }
            return response()->json(['error' => 'Unauthorized: Invalid or inactive license'], 401);
        }

        // Quad-Lock Check: Domain, License, API Secret, IP
        // API Secret and License are already checked in the query above.
        $domainMismatch = $license->domain_lock && !str_contains($domain, $license->domain_lock);
        $ipMismatch = $license->ip_lock && $license->ip_lock !== $ip;

        if ($domainMismatch || $ipMismatch) {
            $this->fraudService->reportBreach($license, $ip, $domain, $request->headers->all());

            return response()->json(['error' => 'Unauthorized: Origin mismatch detected. License suspended.'], 401);
        }

        return $next($request);
    }
}
