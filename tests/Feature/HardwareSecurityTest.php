<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Product;
use App\Models\License;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\Route;

class HardwareSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Route::get('/api/validate', function () {
            return response()->json(['success' => true]);
        })->middleware('sentinel');
    }

    public function test_it_blocks_on_hwid_mismatch()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-HWID-TEST',
            'api_secret' => 'SEC-HWID-TEST',
            'hwid_lock' => 'HWID-AUTHORIZED',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/validate', [
            'X-License-Key' => 'LIC-HWID-TEST',
            'X-API-Secret' => 'SEC-HWID-TEST',
            'X-Hardware-ID' => 'HWID-ATTACKER',
        ]);

        $response->assertStatus(401);
        $this->assertEquals(1, $license->fresh()->mismatch_count);
    }

    public function test_it_suspends_after_3_strikes()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-3-STRIKE',
            'api_secret' => 'SEC-3-STRIKE',
            'hwid_lock' => 'HWID-AUTHORIZED',
            'is_active' => true,
            'mismatch_count' => 2
        ]);

        $response = $this->getJson('/api/validate', [
            'X-License-Key' => 'LIC-3-STRIKE',
            'X-API-Secret' => 'SEC-3-STRIKE',
            'X-Hardware-ID' => 'HWID-ATTACKER',
        ]);

        $response->assertStatus(401);
        $this->assertFalse($license->fresh()->is_active);
        $this->assertDatabaseHas('breach_logs', [
            'license_id' => $license->id,
        ]);
    }
}
