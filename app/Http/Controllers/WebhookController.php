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

class WebhookController extends Controller
{
    public function handleTelegram(Request $request, AdminActionService $adminActionService)
    {
        $update = $request->all();

        if (isset($update['callback_query'])) {
            $callback = $update['callback_query'];
            $data = $callback['data'];

            if (str_starts_with($data, 'restore_')) {
                $licenseId = str_replace('restore_', '', $data);
                $license = License::find($licenseId);
                if ($license) {
                    $adminActionService->restoreLicense($license);
                }
            } elseif (str_starts_with($data, 'ban_')) {
                $userId = str_replace('ban_', '', $data);
                $user = User::find($userId);
                if ($user) {
                    $adminActionService->banUser($user);
                }
            }
        }

        return response()->json(['status' => 'success']);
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
