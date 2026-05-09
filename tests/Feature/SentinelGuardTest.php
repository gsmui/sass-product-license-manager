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
        ]);

        // Strike 1
        $response = $this->getJson('/test-protected', [
            'X-License-Key' => 'LIC-VALID',
            'X-API-Secret' => 'SEC-VALID',
        ]);
        $response->assertStatus(401)->assertJson(['strike' => '1/3']);
        $this->assertTrue($license->fresh()->is_active);

        // Strike 2
        $response = $this->getJson('/test-protected', [
            'X-License-Key' => 'LIC-VALID',
            'X-API-Secret' => 'SEC-VALID',
        ]);
        $response->assertStatus(401)->assertJson(['strike' => '2/3']);
        $this->assertTrue($license->fresh()->is_active);

        // Strike 3 - Suspension
        $response = $this->getJson('/test-protected', [
            'X-License-Key' => 'LIC-VALID',
            'X-API-Secret' => 'SEC-VALID',
        ]);
        $response->assertStatus(401)->assertJson(['error' => 'Unauthorized: Origin mismatch detected. License suspended.']);
        $this->assertFalse($license->fresh()->is_active);

        $this->assertDatabaseHas('breach_logs', [
            'license_id' => $license->id,
            'attempted_domain' => 'localhost',
        ]);
    }

    public function test_it_validates_hardware_id()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Test', 'price' => 10]);
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-HWID',
            'api_secret' => 'SEC-HWID',
            'hwid_lock' => 'REAL-HWID',
            'is_active' => true,
        ]);

        // Wrong HWID
        $response = $this->getJson('/test-protected', [
            'X-License-Key' => 'LIC-HWID',
            'X-API-Secret' => 'SEC-HWID',
            'X-Hardware-ID' => 'WRONG-HWID'
        ]);
        $response->assertStatus(401)->assertJson(['strike' => '1/3']);

        // Correct HWID
        $response = $this->getJson('/test-protected', [
            'X-License-Key' => 'LIC-HWID',
            'X-API-Secret' => 'SEC-HWID',
            'X-Hardware-ID' => 'REAL-HWID'
        ]);
        $response->assertStatus(200);
        $this->assertEquals(0, $license->fresh()->mismatch_count);
    }
}
