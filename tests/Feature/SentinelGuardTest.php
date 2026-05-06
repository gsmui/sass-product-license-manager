<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SentinelGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/test-protected', function () {
            return response()->json(['success' => true]);
        })->middleware('sentinel');
    }

    public function test_it_blocks_request_without_credentials()
    {
        $response = $this->getJson('/test-protected');

        $response->assertStatus(401)
            ->assertJson(['error' => 'Unauthorized: Missing credentials']);
    }

    public function test_it_blocks_request_with_invalid_credentials()
    {
        $response = $this->getJson('/test-protected', [
            'X-License-Key' => 'GSMS-INVALID',
            'X-API-Secret' => 'SEC-INVALID',
        ]);

        $response->assertStatus(401)
            ->assertJson(['error' => 'Unauthorized: Invalid or inactive license']);
    }

    public function test_it_allows_request_with_valid_credentials()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Test', 'price' => 10]);
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-VALID',
            'api_secret' => 'SEC-VALID',
            'is_active' => true,
        ]);

        $response = $this->getJson('/test-protected', [
            'X-License-Key' => 'GSMS-VALID',
            'X-API-Secret' => 'SEC-VALID',
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_it_blocks_and_suspends_on_domain_mismatch_after_3_strikes()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Test', 'price' => 10]);
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-VALID',
            'api_secret' => 'SEC-VALID',
            'domain_lock' => 'authorized.com',
            'is_active' => true,
            'mismatch_count' => 2
        ]);

        // Request from localhost (mismatch) - strike 3
        $response = $this->getJson('/test-protected', [
            'X-License-Key' => 'GSMS-VALID',
            'X-API-Secret' => 'SEC-VALID',
        ]);

        $response->assertStatus(401)
            ->assertJson(['error' => 'Unauthorized: 3-strike mismatch detected. License suspended.']);

        $this->assertFalse($license->fresh()->is_active);
        $this->assertDatabaseHas('breach_logs', [
            'license_id' => $license->id,
            'attempted_domain' => 'localhost',
        ]);
    }
}
