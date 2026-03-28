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

    protected function getGeoData(string $ip): array
    {
        // Mocking geo-data for demonstration
        $locations = [
            '127.0.0.1' => ['city' => 'Localhost', 'country' => 'Internal'],
            '8.8.8.8' => ['city' => 'Mountain View', 'country' => 'USA'],
        ];

        return $locations[$ip] ?? [
            'city' => 'Dubai',
            'country' => 'UAE',
        ];
    }

    protected function sendTelegramAlert(License $license, BreachLog $breach)
    {
        $chatId = env('TELEGRAM_ADMIN_CHAT_ID');
        if (!$chatId) return;

        $geo = $breach->geo_data;
        $location = "{$geo['city']}, {$geo['country']}";

        $message = "🚨 *SECURITY BREACH DETECTED* 🚨\n\n";
        $message .= "👤 *User ID:* `{$license->user_id}`\n";
        $message .= "🔑 *License:* `{$license->license_key}`\n";
        $message .= "🌐 *Attempted Domain:* `{$breach->attempted_domain}`\n";
        $message .= "📍 *Attacker IP:* `{$breach->attempted_ip}` ({$location})\n";
        $message .= "📉 *Strikes:* `{$license->mismatch_count}/3`\n\n";

        if ($license->is_active) {
            $message .= "⚠️ *Status:* `WARNING ISSUED`\n";
        } else {
            $message .= "🛑 *Status:* `LICENSE AUTO-TERMINATED`\n";
        }

        $message .= "🛡️ *Action:* `SentinelGuard triggered.`";

        $inline_keyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '✅ Forgive/Restore', 'callback_data' => 'restore_' . $license->id],
                    ['text' => '❌ Permanent Ban', 'callback_data' => 'ban_' . $license->user_id],
                ],
                [
                    ['text' => '🔍 View Detailed Logs', 'url' => config('app.url') . '/admin/breach-logs'],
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
