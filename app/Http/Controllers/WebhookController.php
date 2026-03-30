<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Product;
use App\Models\License;
use App\Models\Transaction;
use App\Services\LicenseService;
use App\Mail\LicenseGenerated;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class WebhookController extends Controller
{
    public function handleStripe(Request $request, LicenseService $licenseService)
    {
        $data = $request->all();

        if ($data['type'] === 'checkout.session.completed') {
            $email = $data['data']['object']['customer_details']['email'];
            $productId = $data['data']['object']['metadata']['product_id'] ?? null;
            $sellerId = $data['data']['object']['metadata']['seller_id'] ?? null;

            $user = User::where('email', $email)->first();
            $product = Product::find($productId);
            $seller = User::find($sellerId);

            if ($user && $product) {
                DB::transaction(function () use ($user, $product, $seller, $licenseService) {
                    $keys = $licenseService->generateKeys();

                    License::create([
                        'user_id' => $user->id,
                        'product_id' => $product->id,
                        'license_key' => $keys['license_key'],
                        'api_secret' => $keys['api_secret'],
                        'is_active' => true,
                    ]);

                    if ($seller) {
                        $amount = $product->price * 0.7; // 70% to seller
                        $seller->increment('pending_balance', $amount);

                        Transaction::create([
                            'user_id' => $seller->id,
                            'amount' => $amount,
                            'type' => 'credit',
                            'status' => 'pending',
                            'description' => "Sale of {$product->name}"
                        ]);
                    }

                    Mail::to($user->email)->send(new LicenseGenerated($keys['license_key'], $keys['api_secret']));
                });
            }
        }

        return response()->json(['status' => 'success']);
    }

    public function handleTelegram(Request $request, \App\Services\AdminActionService $adminActionService)
    {
        // Simple security check for Telegram webhook
        $secretToken = $request->header('X-Telegram-Bot-Api-Secret-Token');
        if ($secretToken !== env('TELEGRAM_WEBHOOK_TOKEN')) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $botToken = env('TELEGRAM_BOT_TOKEN');
        $botUsername = env('TELEGRAM_BOT_USERNAME');

        if ($botToken && $botUsername) {
            new \Longman\TelegramBot\Telegram($botToken, $botUsername);
        }

        $callbackQuery = $request->input('callback_query');

        if ($callbackQuery) {
            $data = $callbackQuery['data'];
            $chatId = $callbackQuery['message']['chat']['id'];

            if (str_starts_with($data, 'restore_')) {
                $licenseId = str_replace('restore_', '', $data);
                $adminActionService->restoreLicense((int)$licenseId);
                $message = "✅ License #{$licenseId} has been restored.";
            } elseif (str_starts_with($data, 'ban_')) {
                $userId = str_replace('ban_', '', $data);
                $adminActionService->banUser((int)$userId);
                $message = "❌ User #{$userId} has been permanently banned.";
            }

            if (isset($message)) {
                \Longman\TelegramBot\Request::sendMessage([
                    'chat_id' => $chatId,
                    'text' => $message,
                ]);
            }
        }

        return response()->json(['status' => 'success']);
    }
}
