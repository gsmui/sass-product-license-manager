<?php

namespace App\Jobs;

use App\Models\BreachLog;
use App\Models\License;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Longman\TelegramBot\Request;
use Longman\TelegramBot\Telegram;

class ReportBreachJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        protected License $license,
        protected string $ip,
        protected string $domain,
        protected array $headers = []
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $geoData = $this->getGeoData($this->ip);

        // Log breach
        $breach = BreachLog::create([
            'user_id' => $this->license->user_id,
            'license_id' => $this->license->id,
            'attempted_ip' => $this->ip,
            'attempted_domain' => $this->domain,
            'headers' => $this->headers,
            'geo_data' => $geoData,
        ]);

        $this->sendTelegramAlert($this->license, $breach);
    }

    protected function getGeoData(string $ip): array
    {
        try {
            $response = Http::timeout(5)->get("https://ip-api.com/json/{$ip}");
            if ($response->successful()) {
                return $response->json();
            }
        } catch (\Exception $e) {
            Log::error("Geo-IP Fetch Failed: " . $e->getMessage());
        }

        return [
            'city' => 'Unknown',
            'country' => 'Unknown',
            'status' => 'fail'
        ];
    }

    protected function sendTelegramAlert(License $license, BreachLog $breach)
    {
        $botToken = config('services.telegram.bot_token');
        $botUsername = config('services.telegram.bot_username');
        $chatId = config('services.telegram.admin_chat_id');

        if (!$botToken || !$botUsername || !$chatId) {
            Log::warning("Telegram Configuration Missing. Alert not sent.");
            return;
        }

        new Telegram($botToken, $botUsername);

        $geo = $breach->geo_data;
        $location = ($geo['city'] ?? 'Unknown') . ', ' . ($geo['country'] ?? 'Unknown');

        $message = "🚨 *BREACH DETECTED* 🚨\n\n";
        $message .= "User ID: `{$license->user_id}`\n";
        $message .= "License: `{$license->license_key}`\n";
        $message .= "IP: `{$breach->attempted_ip}`\n";
        $message .= "Location: *{$location}*\n";
        $message .= "Domain: `{$breach->attempted_domain}`\n\n";
        $message .= "Status: *LICENSE AUTO-TERMINATED*";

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
