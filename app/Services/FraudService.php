<?php

namespace App\Services;

use App\Models\License;
use App\Models\BreachLog;
use App\Jobs\SendTelegramAlert;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class FraudService
{
    public function reportBreach(?License $license, string $ip, string $domain, array $headers = [], ?string $licenseKey = null)
    {
        if ($license) {
            // Increment mismatch count
            $license->increment('mismatch_count');

            // 3-strike logic for mismatches
            if ($license->mismatch_count >= 3) {
                $license->update(['is_active' => false]);
            }
        }

        // Log breach
        $breach = BreachLog::create([
            'user_id' => $license?->user_id,
            'license_id' => $license?->id,
            'attempted_ip' => $ip,
            'attempted_domain' => $domain,
            'headers' => $headers,
            'geo_data' => $this->getGeoData($ip),
        ]);

        // Dispatch Async Telegram alert
        SendTelegramAlert::dispatch($license, $breach, $licenseKey);

        return $breach;
    }

    protected function getGeoData(string $ip): array
    {
        try {
            $response = Http::get("http://ip-api.com/json/{$ip}");
            if ($response->successful()) {
                $data = $response->json();
                return [
                    'city' => $data['city'] ?? 'Unknown',
                    'country' => $data['country'] ?? 'Unknown',
                ];
            }
        } catch (\Exception $e) {
            Log::error("Geo-IP Lookup Failed: " . $e->getMessage());
        }

        return [
            'city' => 'Unknown',
            'country' => 'Unknown',
        ];
    }
}
