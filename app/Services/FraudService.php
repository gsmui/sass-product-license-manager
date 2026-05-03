<?php

namespace App\Services;

use App\Models\License;
use App\Models\BreachLog;
use Longman\TelegramBot\Request;
use Longman\TelegramBot\Telegram;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class FraudService
{
    public function __construct()
    {
        $botToken = config('services.telegram.bot_token');
        $botUsername = config('services.telegram.bot_username');

        if ($botToken && $botUsername) {
            try {
                new Telegram($botToken, $botUsername);
            } catch (\Exception $e) {
                Log::error("Telegram Init Failed: " . $e->getMessage());
            }
        }
    }

    public function reportBreach(License $license, string $ip, string $domain, array $headers = [])
    {
        // 3-strike logic
        $license->increment('mismatch_count');

        if ($license->mismatch_count >= 3) {
            $license->update(['is_active' => false]);
        }

        // Log breach
        $breach = BreachLog::create([
            'user_id' => $license->user_id,
            'license_id' => $license->id,
            'attempted_ip' => $ip,
            'attempted_domain' => $domain,
            'headers' => $headers,
            'geo_data' => $this->getGeoData($ip),
        ]);

        // Send Telegram alert
        $this->sendTelegramAlert($license, $breach);

        return $breach;
    }

    public function logAnonymousBreach(string $ip, string $domain, array $headers = [], ?string $licenseKey = null)
    {
        return BreachLog::create([
            'attempted_ip' => $ip,
            'attempted_domain' => $domain,
            'headers' => $headers,
            'geo_data' => $this->getGeoData($ip),
            'metadata' => $licenseKey ? ['attempted_license_key' => $licenseKey] : null,
        ]);
    }

    protected function getGeoData(string $ip): array
    {
        try {
            $response = Http::timeout(3)->get("http://ip-api.com/json/{$ip}");
            if ($response->successful()) {
                $data = $response->json();
                return [
                    'city' => $data['city'] ?? 'Unknown',
                    'country' => $data['country'] ?? 'Unknown',
                    'isp' => $data['isp'] ?? 'Unknown',
                ];
            }
        } catch (\Exception $e) {
            Log::error("GeoIP Lookup Failed: " . $e->getMessage());
        }

        return [
            'city' => 'Unknown',
            'country' => 'Unknown',
        ];
    }

    protected function sendTelegramAlert(License $license, BreachLog $breach)
    {
        $chatId = config('services.telegram.admin_chat_id');
        if (!$chatId) return;

        $status = $license->is_active ? "⚠️ WARNING ({$license->mismatch_count}/3 Strikes)" : "🚨 LICENSE AUTO-TERMINATED";
        $geo = ($breach->geo_data['city'] ?? 'Unknown') . ", " . ($breach->geo_data['country'] ?? 'Unknown');

        $message = "🚨 *INTEGRITY BREACH* 🚨\n\n";
        $message .= "*Status:* {$status}\n";
        $message .= "*User ID:* {$license->user_id}\n";
        $message .= "*License ID:* {$license->id}\n";
        $message .= "*IP:* `{$breach->attempted_ip}`\n";
        $message .= "*Geo:* {$geo}\n";
        $message .= "*Domain:* `{$breach->attempted_domain}`\n";

        $inline_keyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '✅ Forgive/Restore', 'callback_data' => 'restore_license_' . $license->id],
                    ['text' => '❌ Permanent Ban', 'callback_data' => 'ban_user_' . $license->user_id],
                ],
                [
                    ['text' => '🔍 View Logs', 'url' => config('app.url') . '/admin/breach-logs'],
                ]
            ]
        ];

        try {
            Request::sendMessage([
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'Markdown',
                'reply_markup' => json_encode($inline_keyboard),
            ]);
        } catch (\Exception $e) {
            Log::error("Telegram Alert Failed: " . $e->getMessage());
        }
    }
}
