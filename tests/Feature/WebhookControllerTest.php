<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_handles_stripe_webhook_and_generates_license()
    {
        $user = User::factory()->create(['email' => 'customer@example.com']);
        $product = Product::create(['name' => 'Test Product', 'price' => 100.00]);

        $payload = [
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'customer_details' => ['email' => 'customer@example.com'],
                    'metadata' => ['product_id' => $product->id]
                ]
            ]
        ];

        $response = $this->postJson('/webhooks/stripe', $payload);

        $response->assertStatus(200);
        $this->assertDatabaseHas('licenses', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'is_active' => true,
        ]);
        $this->assertEquals(70.00, $user->fresh()->balance);
    }
}
