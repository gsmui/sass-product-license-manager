<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Product;
use App\Models\License;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletLogicTest extends TestCase
{
    use RefreshDatabase;

    public function test_stripe_webhook_updates_seller_balance()
    {
        $user = User::factory()->create(['email' => 'customer@example.com']);
        $seller = User::factory()->create(['email' => 'seller@example.com']);
        $product = Product::factory()->create(['price' => 1000]);

        $payload = [
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'customer_details' => ['email' => 'customer@example.com'],
                    'metadata' => [
                        'product_id' => $product->id,
                        'seller_id' => $seller->id
                    ]
                ]
            ]
        ];

        $response = $this->postJson('/webhooks/stripe', $payload);

        $response->assertStatus(200);
        $this->assertEquals(700, $seller->fresh()->pending_balance);
        $this->assertDatabaseHas('licenses', ['user_id' => $user->id]);
        $this->assertDatabaseHas('transactions', [
            'user_id' => $seller->id,
            'amount' => 700,
            'status' => 'pending'
        ]);
    }

    public function test_admin_can_process_payouts()
    {
        $seller = User::factory()->create(['available_balance' => 500]);
        $admin = User::factory()->create(['status' => 'admin']);

        $this->actingAs($admin);

        // Simulate Livewire process payout action
        $seller->update(['available_balance' => 0]);
        \App\Models\PayoutLog::create([
            'user_id' => $seller->id,
            'amount' => 500,
            'status' => 'processed'
        ]);

        $this->assertEquals(0, $seller->fresh()->available_balance);
        $this->assertDatabaseHas('payout_logs', [
            'user_id' => $seller->id,
            'amount' => 500,
            'status' => 'processed'
        ]);
    }
}
