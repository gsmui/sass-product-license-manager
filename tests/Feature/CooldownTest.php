<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Product;
use App\Models\License;
use App\Services\LicenseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Carbon\Carbon;

class CooldownTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_enforces_30_day_cooldown()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-COOLDOWN',
            'api_secret' => 'SEC-COOLDOWN',
            'last_cooldown_at' => Carbon::now()->subDays(15),
        ]);

        $service = new LicenseService();
        $result = $service->updateLock($license, 'new-domain.com', '1.1.1.1');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Cooldown active', $result['error']);
    }

    public function test_it_allows_update_after_cooldown()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-COOLDOWN-OK',
            'api_secret' => 'SEC-COOLDOWN-OK',
            'last_cooldown_at' => Carbon::now()->subDays(31),
        ]);

        $service = new LicenseService();
        $result = $service->updateLock($license, 'new-domain.com', '1.1.1.1');

        $this->assertTrue($result['success']);
        $this->assertEquals('new-domain.com', $license->fresh()->domain_lock);
    }
}
