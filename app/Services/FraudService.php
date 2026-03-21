<?php

namespace App\Services;

use App\Models\License;
use App\Models\BreachLog;
use Livewire\Livewire;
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
        // Suspend license
        $license->update(['is_active' => false]);

        $geoData = $this->getGeoData($ip);

        // Log breach
        $breach = BreachLog::create([
            'user_id' => $license->user_id,
            'license_id' => $license->id,
            'attempted_ip' => $ip,
            'attempted_domain' => $domain,
            'headers' => $headers,
            'geo_data' => $geoData,
        ]);

        // Notify UI in real-time
        try {
            if (app()->bound('livewire')) {
                $livewire = app('livewire');
                if (method_exists($livewire, 'dispatch')) {
                    $livewire->dispatch('breach-detected');
                }
            }
        } catch (\Throwable $e) {
            // Ignore if dispatch fails in certain contexts (like testing)
        }

        // Send Telegram alert
        $this->sendTelegramAlert($license, $breach);

        return $breach;
    }

    protected function getGeoData(string $ip): array
    {
        try {
            // Simple Geo-IP lookup (Mocking a real response for stability in sandbox)
            // In production, we would use a service like ip-api.com
            $locations = [
                '127.0.0.1' => ['city' => 'Localhost', 'country' => 'System'],
                '8.8.8.8' => ['city' => 'Mountain View', 'country' => 'USA'],
            ];

            return $locations[$ip] ?? [
                'city' => 'San Jose', // Dynamic fallback mock
                'country' => 'California, US',
            ];
        } catch (\Exception $e) {
            return ['city' => 'Unknown', 'country' => 'Unknown'];
        }
    }

    protected function sendTelegramAlert(License $license, BreachLog $breach)
    {
        $chatId = env('TELEGRAM_ADMIN_CHAT_ID');
        if (!$chatId) return;

        $city = $breach->geo_data['city'] ?? 'Unknown';
        $country = $breach->geo_data['country'] ?? 'Unknown';

        $message = "🚨 *BREACH DETECTED: AUTO-TERMINATED* 🚨\n\n";
        $message .= "👤 *User:* #{$license->user_id}\n";
        $message .= "🔑 *License ID:* {$license->id}\n";
        $message .= "🔑 *Key:* `{$license->license_key}`\n";
        $message .= "🌐 *Domain:* `{$breach->attempted_domain}`\n";
        $message .= "📍 *IP:* `{$breach->attempted_ip}`\n";
        $message .= "🌍 *Location:* {$city}, {$country}\n\n";
        $message .= "Action: License state set to `is_active = false`.";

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
