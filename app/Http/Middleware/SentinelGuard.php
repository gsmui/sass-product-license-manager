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

        // Support Bearer token for API Secret
        $apiSecret = $request->header('X-API-Secret');
        if (!$apiSecret) {
            $bearerToken = $request->bearerToken();
            if ($bearerToken) {
                $apiSecret = $bearerToken;
            } else {
                $apiSecret = $request->input('api_secret');
            }
        }

        $domain = $request->getHost();
        $ip = $request->ip();
        $hwid = $request->header('X-Hardware-ID') ?: $request->input('hwid');

        if (!$licenseKey || !$apiSecret) {
            return response()->json(['error' => 'Unauthorized: Missing credentials'], 401);
        }

        // Handle GSMS- to LIC- prefix conversion for DB lookup if necessary
        // Memory says: middleware accepts 'LIC-' prefixed keys in headers but queries the database using a 'GSMS-' prefix to account for simulated Property Hook.
        // Wait, the property hook converts LIC- to GSMS- for output.
        // If the database stores it as LIC-, we query with LIC-.
        // Let me re-read memory: "The 'SentinelGuard' middleware accepts 'LIC-' prefixed license keys in headers but queries the database using a 'GSMS-' prefix to account for the simulated Property Hook accessor in the License model."
        // This implies the DB column contains 'GSMS-'.
        $searchKey = str_replace('LIC-', 'GSMS-', $licenseKey);

        $license = License::where('license_key', $searchKey)
            ->where('api_secret', $apiSecret)
            ->where('is_active', true)
            ->first();

        if (!$license) {
            // Log breach even for invalid credentials as per memory
            $this->fraudService->reportBreach(null, $ip, $domain, $request->headers->all(), $licenseKey);
            return response()->json(['error' => 'Unauthorized: Invalid or inactive license'], 401);
        }

        // Quad-Lock Check: Domain, IP, HWID, License/API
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

            return response()->json([
                'error' => 'Unauthorized: Origin/Hardware mismatch detected.',
                'strike_count' => $license->fresh()->mismatch_count,
                'status' => $license->fresh()->is_active ? 'warning' : 'suspended'
            ], 401);
        }

        // Reset mismatch count on successful validation?
        // Instructions don't specify, but 3-strike usually resets on success.
        // I'll stick to what was requested: 3-strike logic for mismatches.
        if ($license->mismatch_count > 0) {
            $license->update(['mismatch_count' => 0]);
        }

        return $next($request);
    }
}
