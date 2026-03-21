<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_restores_license()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Test', 'price' => 10]);
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-1',
            'api_secret' => 'SEC-1',
            'is_active' => false,
        ]);

        $this->post(route('admin.restore', $license->id));

        $this->assertTrue($license->refresh()->is_active);
    }

    public function test_it_bans_user_and_terminates_licenses()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Test', 'price' => 10]);
        $license = License::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'license_key' => 'LIC-1',
            'api_secret' => 'SEC-1',
            'is_active' => true,
        ]);

        $this->post(route('admin.ban', $user->id));

        $this->assertEquals('banned', $user->refresh()->status);
        $this->assertFalse($license->refresh()->is_active);
    }
}
