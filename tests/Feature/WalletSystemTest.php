<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_updates_pending_balance_on_sale()
    {
        $customer = User::factory()->create(['email' => 'customer@example.com']);
        $seller = User::factory()->create(['email' => 'seller@example.com']);
        $product = Product::create(['name' => 'Test Product', 'price' => 100.00]);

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

        $this->postJson('/webhooks/stripe', $payload);

        $seller->refresh();
        $this->assertEquals(70.00, $seller->pending_balance);
        $this->assertEquals(0, $seller->available_balance);

        $this->assertDatabaseHas('transactions', [
            'user_id' => $seller->id,
            'amount' => 70.00,
            'type' => 'credit',
            'status' => 'pending'
        ]);
    }
}
