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
    public function handleTelegram(Request $request)
    {
        $token = $request->header('X-Telegram-Bot-Api-Secret-Token');
        if (!$token || $token !== env('TELEGRAM_WEBHOOK_TOKEN')) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $data = $request->all();

        if (isset($data['callback_query'])) {
            $callbackQuery = $data['callback_query'];
            $callbackData = $callbackQuery['data'];
            $chatId = $callbackQuery['message']['chat']['id'];

            if (str_starts_with($callbackData, 'restore_')) {
                $licenseId = str_replace('restore_', '', $callbackData);
                $license = \App\Models\License::find($licenseId);
                if ($license) {
                    $license->update(['is_active' => true]);
                    \Longman\TelegramBot\Request::answerCallbackQuery([
                        'callback_query_id' => $callbackQuery['id'],
                        'text' => 'License restored successfully.'
                    ]);
                    \Longman\TelegramBot\Request::sendMessage([
                        'chat_id' => $chatId,
                        'text' => "✅ License {$license->license_key} has been restored."
                    ]);
                }
            } elseif (str_starts_with($callbackData, 'ban_')) {
                $userId = str_replace('ban_', '', $callbackData);
                $user = \App\Models\User::find($userId);
                if ($user) {
                    $user->update(['status' => 'suspended']);
                    $user->licenses()->update(['is_active' => false]);
                    \Longman\TelegramBot\Request::answerCallbackQuery([
                        'callback_query_id' => $callbackQuery['id'],
                        'text' => 'User banned successfully.'
                    ]);
                    \Longman\TelegramBot\Request::sendMessage([
                        'chat_id' => $chatId,
                        'text' => "❌ User #{$userId} and all their licenses have been banned."
                    ]);
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }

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
}
