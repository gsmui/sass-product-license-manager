<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\License;
use App\Services\AdminActionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_release_settlement()
    {
        $seller = User::factory()->create(['available_balance' => 1000]);
        $service = new AdminActionService();

        $result = $service->releaseSettlement($seller);

        $this->assertTrue($result['success']);
        $this->assertEquals(1000, $result['amount']);
        $this->assertEquals(0, $seller->fresh()->available_balance);
        $this->assertDatabaseHas('payout_logs', [
            'user_id' => $seller->id,
            'amount' => 1000,
            'status' => 'processed'
        ]);
    }

    public function test_admin_can_toggle_user_access()
    {
        $user = User::factory()->create(['status' => 'active']);
        $license = License::factory()->create([
            'user_id' => $user->id,
            'is_active' => true
        ]);

        $service = new AdminActionService();

        // Toggle to suspended
        $service->toggleAccess($user);

        $this->assertEquals('suspended', $user->fresh()->status);
        $this->assertFalse($license->fresh()->is_active);

        // Toggle back to active
        $service->toggleAccess($user);
        $this->assertEquals('active', $user->fresh()->status);
    }
}
