<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\Product;
use App\Models\User;
use App\Services\LicenseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicenseServiceTest extends TestCase
{
    use RefreshDatabase;

    protected LicenseService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new LicenseService();
    }

    public function test_it_generates_keys()
    {
        $keys = $this->service->generateKeys();

        $this->assertStringStartsWith('LIC-', $keys['license_key']);
        $this->assertStringStartsWith('SEC-', $keys['api_secret']);
        $this->assertEquals(20, strlen($keys['license_key']));
        $this->assertEquals(36, strlen($keys['api_secret']));
    }

    public function test_it_enforces_cooldown()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Test', 'price' => 10]);
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-1',
            'api_secret' => 'SEC-1',
            'last_cooldown_at' => now(),
        ]);

        $result = $this->service->updateLock($license, 'new-domain.com', '1.1.1.1', 'HWID-1');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Cooldown active', $result['error']);
    }

    public function test_it_allows_update_after_cooldown()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Test', 'price' => 10]);
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-1',
            'api_secret' => 'SEC-1',
            'last_cooldown_at' => now()->subDays(31),
        ]);

        $result = $this->service->updateLock($license, 'new-domain.com', '1.1.1.1', 'HWID-1');

        $this->assertTrue($result['success']);
        $this->assertEquals('new-domain.com', $license->fresh()->domain_lock);
        $this->assertEquals('HWID-1', $license->fresh()->hwid_lock);
    }
}
