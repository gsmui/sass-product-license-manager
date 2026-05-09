<?php

namespace App\Services;

use App\Models\User;
use App\Models\License;
use App\Models\PayoutLog;
use Illuminate\Support\Facades\Mail;
use App\Mail\PayoutProcessed;
use Illuminate\Support\Facades\DB;

class AdminActionService
{
    /**
     * Move all pending balance to available balance for a specific user.
     * This simulates the completion of a settlement period.
     */
    public function settleBalances(User $user): array
    {
        if ($user->pending_balance <= 0) {
            return ['success' => false, 'error' => 'No pending funds available for settlement.'];
        }

        $amount = $user->pending_balance;

        DB::transaction(function () use ($user, $amount) {
            $user->increment('available_balance', $amount);
            $user->update(['pending_balance' => 0]);

            $user->transactions()->create([
                'amount' => $amount,
                'type' => 'credit',
                'status' => 'completed',
                'description' => 'Settlement: Pending balance moved to available.'
            ]);
        });

        return ['success' => true, 'amount' => $amount];
    }

    public function releaseSettlement(User $seller): array
    {
        if ($seller->available_balance <= 0) {
            return ['success' => false, 'error' => 'INSIGHT: Insufficient liquid assets for settlement.'];
        }

        $amount = $seller->available_balance;

        DB::transaction(function () use ($seller, $amount) {
            PayoutLog::create([
                'user_id' => $seller->id,
                'amount' => $amount,
                'status' => 'processed',
                'processed_at' => now(),
            ]);

            $seller->update(['available_balance' => 0]);

            $seller->transactions()->create([
                'amount' => $amount,
                'type' => 'debit',
                'status' => 'completed',
                'description' => 'Payout processed.'
            ]);

            // Mail::to($seller->email)->send(new PayoutProcessed($amount));
        });

        return ['success' => true, 'amount' => $amount];
    }

    public function toggleAccess(User $user): void
    {
        $user->status = $user->status === 'active' ? 'suspended' : 'active';
        $user->save();

        if ($user->status === 'suspended') {
            $user->licenses()->update(['is_active' => false]);
        }
    }
}
