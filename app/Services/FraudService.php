<?php

namespace App\Services;

use App\Models\License;
use App\Models\BreachLog;
use Longman\TelegramBot\Request;
use Longman\TelegramBot\Telegram;
use Illuminate\Support\Facades\Log;

class FraudService
{
    public function __construct()
    {
        $botToken = env('TELEGRAM_BOT_TOKEN');
        $botUsername = env('TELEGRAM_BOT_USERNAME');

        if ($botToken && $botUsername) {
            new Telegram($botToken, $botUsername);
        }
    }

    public function reportBreach(License $license, string $ip, string $domain, array $headers = [])
    {
        // 3-strike logic
        $license->incrementMismatch();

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

    protected function getGeoData(string $ip): array
    {
        try {
            $response = \Illuminate\Support\Facades\Http::get("http://ip-api.com/json/{$ip}");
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

    protected function sendTelegramAlert(License $license, BreachLog $breach)
    {
        $chatId = env('TELEGRAM_ADMIN_CHAT_ID');
        if (!$chatId) return;

        $geo = $breach->geo_data ?? ['city' => 'Unknown', 'country' => 'Unknown'];

        $message = "🚨 *BREACH DETECTED* 🚨\n\n";
        $message .= "👤 User ID: {$license->user_id}\n";
        $message .= "🔑 License: {$license->license_key}\n";
        $message .= "🌐 Domain: {$breach->attempted_domain}\n";
        $message .= "📍 IP: {$breach->attempted_ip} ({$geo['city']}, {$geo['country']})\n";
        $message .= "⚖️ Strike: {$license->mismatch_count}/3\n";
        $message .= "📡 HWID: " . ($breach->headers['x-hardware-id'][0] ?? 'N/A') . "\n\n";

        if (!$license->is_active) {
            $message .= "⚠️ *STATUS: LICENSE AUTO-TERMINATED*";
        } else {
            $message .= "⚠️ *STATUS: WARNING ISSUED*";
        }

        $inline_keyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '✅ Forgive/Restore', 'callback_data' => 'restore_' . $license->id],
                    ['text' => '❌ Permanent Ban', 'callback_data' => 'ban_' . $license->user_id],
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
