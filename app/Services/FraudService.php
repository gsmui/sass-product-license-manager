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
        // Increment mismatch strikes
        $license->increment('mismatch_count');

        $isTerminated = false;
        if ($license->mismatch_count >= 3) {
            $license->update(['is_active' => false]);
            $isTerminated = true;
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
        $this->sendTelegramAlert($license, $breach, $isTerminated);

        return $breach;
    }

    protected function getGeoData(string $ip): array
    {
        // Enhanced Geo-IP mock for demonstration
        $geoMap = [
            '127.0.0.1' => ['city' => 'Localhost', 'country' => 'Development'],
            '8.8.8.8' => ['city' => 'Mountain View', 'country' => 'USA'],
        ];

        return $geoMap[$ip] ?? [
            'city' => 'Unknown Terminal',
            'country' => 'Global Entry',
        ];
    }

    protected function sendTelegramAlert(License $license, BreachLog $breach, bool $isTerminated)
    {
        $chatId = env('TELEGRAM_ADMIN_CHAT_ID');
        if (!$chatId) return;

        $statusText = $isTerminated ? "*LICENSE AUTO-TERMINATED*" : "STRIKE {$license->mismatch_count}/3";
        $geo = $breach->geo_data;

        $message = "🚨 *BREACH DETECTED* 🚨\n\n";
        $message .= "User ID: #{$license->user_id}\n";
        $message .= "License ID: #{$license->id}\n";
        $message .= "License Key: `{$license->license_key}`\n";
        $message .= "Origin IP: `{$breach->attempted_ip}`\n";
        $message .= "Geo-Data: {$geo['city']}, {$geo['country']}\n";
        $message .= "Target Domain: `{$breach->attempted_domain}`\n";
        $message .= "Status: {$statusText}";

        $inline_keyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '✅ Forgive', 'callback_data' => 'restore_' . $license->id],
                    ['text' => '❌ Ban User', 'callback_data' => 'ban_' . $license->user_id],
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

            // Dispatch event for real-time terminal
            event(new \App\Events\BreachDetected($breach));
        } catch (\Exception $e) {
            Log::error("Telegram Alert Failed: " . $e->getMessage());
        }
    }
}
