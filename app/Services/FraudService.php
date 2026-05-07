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
        $botToken = config('services.telegram.bot_token');
        $botUsername = config('services.telegram.bot_username');

        if ($botToken && $botUsername) {
            new Telegram($botToken, $botUsername);
        }
    }

    public function reportBreach(License $license, string $ip, string $domain, array $headers = [])
    {
        // Suspend license
        $license->update(['is_active' => false]);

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
                    'isp' => $data['isp'] ?? 'Unknown',
                ];
            }
        } catch (\Exception $e) {
            Log::error("Geo-IP Fetch Failed: " . $e->getMessage());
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

        $geo = $breach->geo_data;
        $location = "{$geo['city']}, {$geo['country']}";

        $message = "🚨 *HIGH-PRIORITY BREACH ALERT* 🚨\n\n";
        $message .= "*ATTACKER DATA:*\n";
        $message .= "• IP: `{$breach->attempted_ip}`\n";
        $message .= "• Location: `{$location}`\n";
        $message .= "• ISP: `" . ($geo['isp'] ?? 'N/A') . "`\n\n";
        $message .= "*TARGET ASSETS:*\n";
        $message .= "• User ID: `{$license->user_id}`\n";
        $message .= "• License ID: `{$license->id}`\n";
        $message .= "• License Key: `{$license->license_key}`\n";
        $message .= "• Attempted Domain: `{$breach->attempted_domain}`\n\n";
        $message .= "🛑 *STATUS: LICENSE AUTO-TERMINATED*";

        $inline_keyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '✅ Forgive / Restore', 'callback_data' => 'restore_' . $license->id],
                    ['text' => '❌ Permanent Ban', 'callback_data' => 'ban_' . $license->user_id],
                ],
                [
                    ['text' => '🔍 View Full Logs', 'url' => config('app.url') . '/admin/breach-logs'],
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
