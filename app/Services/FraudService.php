<?php

namespace App\Services;

use App\Models\License;
use App\Models\SecurityIncident;
use App\Models\User;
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

    public function reportIncident(License $license, string $ip, string $domain, array $headers = [], array $mismatches = [])
    {
        // Increment mismatch count
        $license->increment('mismatch_count');

        // Strike Logic: 3 strikes = auto-suspension
        $suspended = false;
        if ($license->mismatch_count >= 3) {
            $license->update([
                'is_active' => false,
                'status' => 'suspended'
            ]);
            $suspended = true;
        }

        // Log incident in the security_incidents table
        $incident = SecurityIncident::create([
            'user_id' => $license->user_id,
            'license_id' => $license->id,
            'attempted_ip' => $ip,
            'attempted_domain' => $domain,
            'headers' => $headers,
            'geo_data' => $this->getGeoData($ip),
        ]);

        // Send Telegram alert
        $this->sendTelegramAlert($license, $incident, $suspended);

        return $incident;
    }

    protected function getGeoData(string $ip): array
    {
        // Simple mock for geo data provider integration
        return [
            'city' => 'Unknown',
            'country' => 'Unknown',
            'isp' => 'Unknown',
        ];
    }

    protected function sendTelegramAlert(License $license, SecurityIncident $incident, bool $suspended)
    {
        $chatId = env('TELEGRAM_ADMIN_CHAT_ID');
        if (!$chatId) return;

        $statusText = $suspended ? "*LICENSE AUTO-TERMINATED (3 Strikes)*" : "Mismatch Logged ({$license->mismatch_count}/3 Strikes)";
        $geo = "{$incident->geo_data['city']}, {$incident->geo_data['country']}";

        $message = "🚨 *BREACH DETECTED* 🚨\n\n";
        $message .= "User ID: {$license->user_id}\n";
        $message .= "License: {$license->license_key}\n";
        $message .= "IP: {$incident->attempted_ip} ({$geo})\n";
        $message .= "Domain: {$incident->attempted_domain}\n";
        $message .= "Status: {$statusText}";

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
