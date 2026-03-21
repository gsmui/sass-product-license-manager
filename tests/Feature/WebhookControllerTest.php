<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Mail\LicenseGenerated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WebhookControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_handles_stripe_webhook_and_sends_email()
    {
        Mail::fake();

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

        Mail::assertSent(LicenseGenerated::class, function ($mail) use ($user) {
            return $mail->hasTo($user->email);
        });
    }
}
