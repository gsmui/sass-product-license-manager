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
            'X-License-Key' => 'INVALID',
            'X-API-Secret' => 'INVALID',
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
            'X-License-Key' => 'LIC-VALID',
            'X-API-Secret' => 'SEC-VALID',
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_it_blocks_and_increments_strikes_on_mismatch()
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
            'mismatch_count' => 0,
        ]);

        // Request from localhost (mismatch)
        $response = $this->getJson('/test-protected', [
            'X-License-Key' => 'LIC-VALID',
            'X-API-Secret' => 'SEC-VALID',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'error' => 'Unauthorized: Security mismatch detected.',
                'strikes' => 1
            ]);

        $this->assertTrue($license->fresh()->is_active);
        $this->assertEquals(1, $license->fresh()->mismatch_count);
    }

    public function test_it_suspends_license_after_3_strikes()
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
            'mismatch_count' => 2,
        ]);

        $response = $this->getJson('/test-protected', [
            'X-License-Key' => 'LIC-VALID',
            'X-API-Secret' => 'SEC-VALID',
        ]);

        $response->assertStatus(401)
            ->assertJson(['strikes' => 3]);

        $this->assertFalse($license->fresh()->is_active);
    }

    public function test_it_validates_hwid_lock()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Test', 'price' => 10]);
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-VALID',
            'api_secret' => 'SEC-VALID',
            'hwid_lock' => 'HWID-123',
            'is_active' => true,
        ]);

        $response = $this->getJson('/test-protected', [
            'X-License-Key' => 'LIC-VALID',
            'X-API-Secret' => 'SEC-VALID',
            'X-Hardware-ID' => 'HWID-WRONG',
        ]);

        $response->assertStatus(401);
        $this->assertEquals(1, $license->fresh()->mismatch_count);

        $response = $this->getJson('/test-protected', [
            'X-License-Key' => 'LIC-VALID',
            'X-API-Secret' => 'SEC-VALID',
            'X-Hardware-ID' => 'HWID-123',
        ]);

        $response->assertStatus(200);
        $this->assertEquals(0, $license->fresh()->mismatch_count);
    }
}
