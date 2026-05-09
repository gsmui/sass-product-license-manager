<?php

namespace App\Services;

use App\Models\License;
use App\Models\BreachLog;
use App\Models\User;
use Longman\TelegramBot\Request;
use Longman\TelegramBot\Telegram;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Jobs\ReportBreachJob;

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

    /**
     * Dispatch an async job to report the breach.
     */
    public function reportBreach(?License $license, string $ip, string $domain, array $headers = [], ?string $hwid = null)
    {
        if ($license) {
            // Increment strike count synchronously to ensure immediate state update
            $license->increment('mismatch_count');

            // Suspend license on 3rd strike
            if ($license->mismatch_count >= 3) {
                $license->update(['is_active' => false]);
            }
        }

        // Dispatch async job for heavy lifting (Geo-IP and Telegram)
        ReportBreachJob::dispatch($license, $ip, $domain, $headers, $hwid);
    }

    /**
     * Process the breach report (called by the async job)
     */
    public function processBreachReport(?License $license, string $ip, string $domain, array $headers = [], ?string $hwid = null)
    {
        // Log breach
        $breach = BreachLog::create([
            'user_id' => $license?->user_id,
            'license_id' => $license?->id,
            'attempted_ip' => $ip,
            'attempted_domain' => $domain,
            'attempted_hwid' => $hwid,
            'headers' => $headers,
            'geo_data' => $this->getGeoData($ip),
        ]);

        // Send Telegram alert
        if ($license) {
            $this->sendTelegramAlert($license, $breach);
        } else {
             $this->sendUnauthorizedAlert($breach);
        }

        return $breach;
    }

    protected function getGeoData(string $ip): array
    {
        try {
            // Use HTTPS for Geo-IP lookup
            $response = Http::timeout(3)->get("https://ip-api.com/json/{$ip}");
            if ($response->successful()) {
                $data = $response->json();
                return [
                    'city' => $data['city'] ?? 'Unknown',
                    'country' => $data['country'] ?? 'Unknown',
                    'isp' => $data['isp'] ?? 'Unknown',
                    'lat' => $data['lat'] ?? null,
                    'lon' => $data['lon'] ?? null,
                ];
            }
        } catch (\Exception $e) {
            Log::warning("Geo-IP Lookup Failed: " . $e->getMessage());
        }

        return ['city' => 'Unknown', 'country' => 'Unknown'];
    }

    protected function sendTelegramAlert(License $license, BreachLog $breach)
    {
        $chatId = config('services.telegram.admin_chat_id');
        if (!$chatId) return;

        $status = $license->is_active ? "STRIKE {$license->mismatch_count}/3" : "LICENSE AUTO-TERMINATED";
        $geo = ($breach->geo_data['city'] ?? 'Unknown') . ", " . ($breach->geo_data['country'] ?? 'Unknown');

        $message = "🚨 *BREACH DETECTED* 🚨\n\n";
        $message .= "User: #{$license->user_id}\n";
        $message .= "License: `{$license->license_key}`\n";
        $message .= "IP: `{$breach->attempted_ip}`\n";
        $message .= "Geo: {$geo}\n";
        $message .= "Domain: `{$breach->attempted_domain}`\n";
        $message .= "HWID: `{$breach->attempted_hwid}`\n\n";
        $message .= "Status: *{$status}*";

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

    protected function sendUnauthorizedAlert(BreachLog $breach)
    {
        $chatId = config('services.telegram.admin_chat_id');
        if (!$chatId) return;

        $geo = ($breach->geo_data['city'] ?? 'Unknown') . ", " . ($breach->geo_data['country'] ?? 'Unknown');

        $message = "⚠️ *UNAUTHORIZED ATTEMPT* ⚠️\n\n";
        $message .= "IP: `{$breach->attempted_ip}`\n";
        $message .= "Geo: {$geo}\n";
        $message .= "Domain: `{$breach->attempted_domain}`\n";
        $message .= "Status: *BLOCKED*";

        try {
            Request::sendMessage([
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'Markdown',
            ]);
        } catch (\Exception $e) {
            Log::error("Telegram Unauthorized Alert Failed: " . $e->getMessage());
        }
    }
}
