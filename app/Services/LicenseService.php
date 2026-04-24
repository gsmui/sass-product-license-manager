<?php

namespace App\Services;

use App\Models\License;
use Illuminate\Support\Str;
use Carbon\Carbon;

class LicenseService
{
    public function generateKeys(): array
    {
        return [
            'license_key' => 'LIC-' . Str::upper(Str::random(16)),
            'api_secret' => 'SEC-' . Str::upper(Str::random(32)),
        ];
    }

    public function updateLock(License $license, string $domain, string $ip, ?string $hwid = null): array
    {
        $cooldownDays = 30;

        if ($license->last_cooldown_at && $license->last_cooldown_at->diffInDays(now()) < $cooldownDays) {
            $remaining = $cooldownDays - $license->last_cooldown_at->diffInDays(now());
            return [
                'success' => false,
                'error' => "Cooldown active. You can update your locks again in {$remaining} days."
            ];
        }

        $license->update([
            'domain_lock' => $domain,
            'ip_lock' => $ip,
            'hwid_lock' => $hwid,
            'last_cooldown_at' => now(),
        ]);

        return ['success' => true];
    }
}
