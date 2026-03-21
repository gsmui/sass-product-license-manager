<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Product;
use App\Models\License;
use App\Services\LicenseService;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function handleStripe(Request $request, LicenseService $licenseService)
    {
        // Mocking Stripe Webhook Logic
        $data = $request->all();

        if ($data['type'] === 'checkout.session.completed') {
            $email = $data['data']['object']['customer_details']['email'];
            $productId = $data['data']['object']['metadata']['product_id'];

            $user = User::where('email', $email)->first();
            $product = Product::find($productId);

            if ($user && $product) {
                $keys = $licenseService->generateKeys();

                License::create([
                    'user_id' => $user->id,
                    'product_id' => $product->id,
                    'license_key' => $keys['license_key'],
                    'api_secret' => $keys['api_secret'],
                    'is_active' => true,
                ]);

                // Update balance if it's a seller payout
                // For now just update user record
                $user->increment('balance', $product->price * 0.7); // 70% to seller
            }
        }

        return response()->json(['status' => 'success']);
    }
}
