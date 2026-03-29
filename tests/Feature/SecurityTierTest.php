<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SecurityTierTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/api/v1/validate', function () {
            return response()->json(['success' => true]);
        })->middleware('sentinel');
    }

    public function test_4_tier_validation_success()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Test', 'price' => 10]);
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-12345',
            'api_secret' => 'SEC-SECRET',
            'domain_lock' => 'localhost',
            'ip_lock' => '127.0.0.1',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/v1/validate', [
            'X-License-Key' => 'LIC-12345',
            'X-API-Secret' => 'SEC-SECRET',
        ]);

        $response->assertStatus(200);
    }

    public function test_bearer_token_secret_validation()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Test', 'price' => 10]);
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-12345',
            'api_secret' => 'SEC-BEARER',
            'is_active' => true,
        ]);

        $response = $this->withHeaders([
            'X-License-Key' => 'LIC-12345',
            'Authorization' => 'Bearer SEC-BEARER',
        ])->getJson('/api/v1/validate');

        $response->assertStatus(200);
    }

    public function test_3_strike_logic()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Test', 'price' => 10]);
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-12345',
            'api_secret' => 'SEC-SECRET',
            'domain_lock' => 'authorized.com',
            'is_active' => true,
        ]);

        // Strike 1
        $this->getJson('/api/v1/validate', [
            'X-License-Key' => 'LIC-12345',
            'X-API-Secret' => 'SEC-SECRET',
        ])->assertStatus(401);

        $this->assertEquals(1, $license->fresh()->mismatch_count);
        $this->assertTrue($license->fresh()->is_active);

        // Strike 2
        $this->getJson('/api/v1/validate', [
            'X-License-Key' => 'LIC-12345',
            'X-API-Secret' => 'SEC-SECRET',
        ])->assertStatus(401);

        $this->assertEquals(2, $license->fresh()->mismatch_count);
        $this->assertTrue($license->fresh()->is_active);

        // Strike 3 - Terminal
        $this->getJson('/api/v1/validate', [
            'X-License-Key' => 'LIC-12345',
            'X-API-Secret' => 'SEC-SECRET',
        ])->assertStatus(401);

        $license = $license->fresh();
        $this->assertEquals(3, $license->mismatch_count);
        $this->assertFalse($license->is_active);
        $this->assertEquals('suspended', $license->status);
        $this->assertDatabaseHas('security_incidents', ['license_id' => $license->id]);
    }

    public function test_hwid_validation_failure()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Test', 'price' => 10]);
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-12345',
            'api_secret' => 'SEC-SECRET',
            'hwid_lock' => 'VALID-HWID',
            'is_active' => true,
        ]);

        $response = $this->withHeaders([
            'X-License-Key' => 'LIC-12345',
            'X-API-Secret' => 'SEC-SECRET',
            'X-Hardware-ID' => 'INVALID-HWID',
        ])->getJson('/api/v1/validate');

        $response->assertStatus(401);
        $this->assertEquals(1, $license->fresh()->mismatch_count);
    }
}
