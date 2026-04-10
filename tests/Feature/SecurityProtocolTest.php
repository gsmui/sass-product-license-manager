<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Product;
use App\Models\License;
use App\Models\BreachLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SecurityProtocolTest extends TestCase
{
    use RefreshDatabase;

    public function test_quad_lock_middleware_denies_access_on_mismatch()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 100]);
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'GSMS-TEST', // Fixed to GSMS-
            'api_secret' => 'SEC-TEST',
            'domain_lock' => 'secure.gsmserver.com',
            'ip_lock' => '1.2.3.4',
            'is_active' => true,
        ]);

        // Mock API route
        \Route::middleware('sentinel')->get('/api/test-secure', fn() => response()->json(['success' => true]));

        // Attempt from wrong IP/Domain
        $response = $this->withHeaders([
            'X-License-Key' => 'LIC-TEST',
            'X-API-Secret' => 'SEC-TEST',
        ])->get('/api/test-secure');

        $response->assertStatus(401);
        // It shouldn't be inactive yet because of 3-strike logic
        $this->assertTrue($license->fresh()->is_active);
        $this->assertEquals(1, $license->fresh()->mismatch_count);

        $this->assertDatabaseHas('breach_logs', [
            'license_id' => $license->id,
            'attempted_ip' => '127.0.0.1',
        ]);
    }

    public function test_quad_lock_middleware_allows_access_on_match()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 100]);
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'GSMS-MATCH', // Fixed to GSMS-
            'api_secret' => 'SEC-MATCH',
            'domain_lock' => 'localhost',
            'ip_lock' => '127.0.0.1',
            'is_active' => true,
        ]);

        // Mock API route
        \Route::middleware('sentinel')->get('/api/test-secure', fn() => response()->json(['success' => true]));

        $response = $this->withHeaders([
            'X-License-Key' => 'LIC-MATCH',
            'X-API-Secret' => 'SEC-MATCH',
        ])->get('/api/test-secure');

        $response->assertStatus(200);
        $this->assertTrue($license->fresh()->is_active);
    }
}
