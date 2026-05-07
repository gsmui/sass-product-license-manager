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
        // Quad-Lock Extraction
        $licenseKey = $request->header('X-License-Key') ?: $request->input('license_key');
        $apiSecret = $request->header('X-API-Secret') ?: $request->bearerToken() ?: $request->input('api_secret');
        $domain = $request->header('Origin') ?: $request->getHost();
        $ip = $request->ip();
        $hwid = $request->header('X-Hardware-ID');

        if (!$licenseKey || !$apiSecret) {
            // Log attempt even without credentials if it feels like a probe
            return response()->json(['error' => 'Unauthorized: Missing mandatory security headers'], 401);
        }

        // Property Hook simulation (Model will handle the GSMS- prefix internally)
        // Ensure we search by the GSMS- prefix even if LIC- is provided
        $searchKey = str_starts_with($licenseKey, 'LIC-') ? str_replace('LIC-', 'GSMS-', $licenseKey) : $licenseKey;

        $license = License::where('license_key', $searchKey)
            ->where('api_secret', $apiSecret)
            ->first();

        if (!$license || !$license->is_active) {
            return response()->json(['error' => 'Unauthorized: Invalid or terminated license'], 401);
        }

        // Quad-Lock Validation Logic
        $domainMismatch = $license->domain_lock && $license->domain_lock !== $domain;
        $ipMismatch = $license->ip_lock && $license->ip_lock !== $ip;

        if ($domainMismatch || $ipMismatch) {
            $this->fraudService->reportBreach($license, $ip, $domain, $request->headers->all());

            return response()->json([
                'error' => 'SECURITY BREACH: Origin/IP mismatch. License has been AUTO-TERMINATED.',
                'incident_id' => bin2hex(random_bytes(8))
            ], 401);
        }

        return $next($request);
    }
}
