<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\SentinelGuard;

class SecurityTierTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(SentinelGuard::class)->any('/test-protected', function () {
            return response()->json(['success' => true]);
        });
    }

    public function test_it_authorizes_valid_requests()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Test Product', 'price' => 100]);
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-VALID',
            'api_secret' => 'SEC-VALID',
            'domain_lock' => 'localhost',
            'is_active' => true,
        ]);

        $response = $this->call('GET', '/test-protected', [], [], [], [
            'HTTP_X-License-Key' => 'LIC-VALID',
            'HTTP_X-API-Secret' => 'SEC-VALID',
            'HTTP_HOST' => 'localhost',
        ]);

        $response->assertStatus(200);
    }

    public function test_it_rejects_missing_credentials()
    {
        $response = $this->getJson('/test-protected');
        $response->assertStatus(401);
        $response->assertJson(['error' => 'Unauthorized: Missing credentials']);
    }

    public function test_it_rejects_invalid_license()
    {
        $response = $this->withHeaders([
            'X-License-Key' => 'LIC-INVALID',
            'X-API-Secret' => 'SEC-INVALID',
        ])->getJson('/test-protected');

        $response->assertStatus(401);
        $response->assertJson(['error' => 'Unauthorized: Invalid or inactive license']);
    }

    public function test_it_rejects_mismatched_domain_and_suspends_license()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Test Product', 'price' => 100]);
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-VALID',
            'api_secret' => 'SEC-VALID',
            'domain_lock' => 'trusted.com',
            'is_active' => true,
        ]);

        // Mismatched Host
        $response = $this->call('GET', '/test-protected', [], [], [], [
            'HTTP_X-License-Key' => 'LIC-VALID',
            'HTTP_X-API-Secret' => 'SEC-VALID',
            'HTTP_HOST' => 'evil.com',
        ]);

        $response->assertStatus(401);
        $response->assertJson(['tier_breach' => true]);

        $license->refresh();
        $this->assertEquals(1, $license->mismatch_count);
        $this->assertTrue($license->is_active);

        // Second mismatch
        $this->call('GET', '/test-protected', [], [], [], [
            'HTTP_X-License-Key' => 'LIC-VALID',
            'HTTP_X-API-Secret' => 'SEC-VALID',
            'HTTP_HOST' => 'evil2.com',
        ]);

        // Third mismatch
        $this->call('GET', '/test-protected', [], [], [], [
            'HTTP_X-License-Key' => 'LIC-VALID',
            'HTTP_X-API-Secret' => 'SEC-VALID',
            'HTTP_HOST' => 'evil3.com',
        ]);

        $license->refresh();
        $this->assertEquals(3, $license->mismatch_count);
        $this->assertFalse($license->is_active);
    }

    public function test_it_checks_hwid_if_provided()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Test Product', 'price' => 100]);
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-VALID',
            'api_secret' => 'SEC-VALID',
            'hwid_lock' => 'HWID-123',
            'is_active' => true,
        ]);

        // Wrong HWID (3 times to trigger suspension)
        for ($i = 0; $i < 3; $i++) {
            $response = $this->withHeaders([
                'X-License-Key' => 'LIC-VALID',
                'X-API-Secret' => 'SEC-VALID',
                'X-Hardware-ID' => 'HWID-WRONG'
            ])->getJson('/test-protected');
            $response->assertStatus(401);
        }

        $this->assertFalse($license->fresh()->is_active);
    }
}
