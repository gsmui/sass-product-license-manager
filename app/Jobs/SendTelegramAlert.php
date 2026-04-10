<?php

namespace App\Jobs;

use App\Models\License;
use App\Models\BreachLog;
use Longman\TelegramBot\Request;
use Longman\TelegramBot\Telegram;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendTelegramAlert implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        protected ?License $license,
        protected BreachLog $breach,
        protected ?string $rawLicenseKey = null
    ) {
    }

    public function handle(): void
    {
        $botToken = env('TELEGRAM_BOT_TOKEN');
        $botUsername = env('TELEGRAM_BOT_USERNAME');
        $chatId = env('TELEGRAM_ADMIN_CHAT_ID');

        if (!$botToken || !$botUsername || !$chatId) {
            return;
        }

        try {
            new Telegram($botToken, $botUsername);

            $status = "Strike {$this->license?->mismatch_count}/3";
            if ($this->license && !$this->license->is_active) {
                $status = "*TERMINATED (3 Strikes)*";
            } elseif (!$this->license) {
                $status = "*INVALID CREDENTIALS*";
            }

            $geo = ($this->breach->geo_data['city'] ?? 'Unknown') . ', ' . ($this->breach->geo_data['country'] ?? 'Unknown');

            $message = "🚨 *BREACH DETECTED* 🚨\n\n";
            $message .= "User ID: " . ($this->license?->user_id ?? 'N/A') . "\n";
            $message .= "License: " . ($this->license?->license_key ?? $this->rawLicenseKey ?? 'UNKNOWN') . "\n";
            $message .= "IP: {$this->breach->attempted_ip} ({$geo})\n";
            $message .= "Domain: {$this->breach->attempted_domain}\n";
            $message .= "Status: {$status}";

            $inline_keyboard = [
                'inline_keyboard' => [
                    [
                        ['text' => '✅ Forgive/Restore', 'callback_data' => 'restore_' . ($this->license->id ?? 0)],
                        ['text' => '❌ Permanent Ban', 'callback_data' => 'ban_' . ($this->license?->user_id ?? 0)],
                    ],
                    [
                        ['text' => '🔍 View Logs', 'url' => config('app.url') . '/admin/breach-logs'],
                    ]
                ]
            ];

            Request::sendMessage([
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'Markdown',
                'reply_markup' => json_encode($inline_keyboard),
            ]);
        } catch (\Exception $e) {
            Log::error("Telegram Alert Job Failed: " . $e->getMessage());
        }
    }
}
