<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Product;
use App\Models\License;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\Route;

class SecurityProtocolTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Route::middleware('sentinel')->get('/api/test-secure', fn() => response()->json(['success' => true]));
    }

    public function test_quad_lock_middleware_denies_access_on_mismatch()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 100]);
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-TEST',
            'api_secret' => 'SEC-TEST',
            'domain_lock' => 'secure.gsmserver.com',
            'ip_lock' => '1.2.3.4',
            'is_active' => true,
        ]);

        // Attempt from wrong IP/Domain - strike 1
        // Default host in tests is localhost
        $response = $this->withHeaders([
            'X-License-Key' => 'GSMS-TEST',
            'X-API-Secret' => 'SEC-TEST',
        ])->get('/api/test-secure');

        $response->assertStatus(401);
        $this->assertEquals(1, $license->fresh()->mismatch_count);
    }

    public function test_quad_lock_middleware_allows_access_on_match()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 100]);
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-MATCH',
            'api_secret' => 'SEC-MATCH',
            'domain_lock' => 'localhost',
            'ip_lock' => '127.0.0.1',
            'is_active' => true,
        ]);

        $response = $this->withHeaders([
            'X-License-Key' => 'GSMS-MATCH',
            'X-API-Secret' => 'SEC-MATCH',
        ])->get('/api/test-secure');

        $response->assertStatus(200);
        $this->assertTrue($license->fresh()->is_active);
    }
}
