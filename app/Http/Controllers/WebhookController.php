<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Product;
use App\Models\License;
use App\Models\Transaction;
use App\Services\LicenseService;
use App\Services\AdminActionService;
use App\Mail\LicenseGenerated;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function handleStripe(Request $request, LicenseService $licenseService)
    {
        $data = $request->all();

        if (isset($data['type']) && $data['type'] === 'checkout.session.completed') {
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
                        'status' => 'active',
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

    public function handleTelegram(Request $request, AdminActionService $adminActionService)
    {
        $update = $request->all();

        if (isset($update['callback_query'])) {
            $data = $update['callback_query']['data'];
            $callbackQueryId = $update['callback_query']['id'];

            try {
                if (str_starts_with($data, 'restore_')) {
                    $licenseId = (int) str_replace('restore_', '', $data);
                    $adminActionService->restoreLicense($licenseId);
                    $message = "✅ License #{$licenseId} restored successfully.";
                } elseif (str_starts_with($data, 'ban_')) {
                    $userId = (int) str_replace('ban_', '', $data);
                    $adminActionService->banUser($userId);
                    $message = "❌ User #{$userId} banned and all licenses terminated.";
                }

                return response()->json([
                    'method' => 'answerCallbackQuery',
                    'callback_query_id' => $callbackQueryId,
                    'text' => $message ?? 'Unknown action',
                ]);
            } catch (\Exception $e) {
                Log::error("Telegram Webhook Error: " . $e->getMessage());
            }
        }

        return response()->json(['status' => 'success']);
    }
}
