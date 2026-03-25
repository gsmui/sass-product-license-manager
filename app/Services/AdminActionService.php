<?php

namespace App\Services;

use App\Models\User;
use App\Models\License;
use App\Models\PayoutLog;
use Illuminate\Support\Facades\Mail;
use App\Mail\PayoutProcessed;

class AdminActionService
{
    public function releaseSettlement(User $seller): array
    {
        if ($seller->available_balance <= 0) {
            return ['success' => false, 'error' => 'INSIGHT: Insufficient liquid assets for settlement.'];
        }

        $amount = $seller->available_balance;

        \DB::transaction(function () use ($seller, $amount) {
            PayoutLog::create([
                'user_id' => $seller->id,
                'amount' => $amount,
                'status' => 'processed',
                'processed_at' => now(),
            ]);

            $seller->update(['available_balance' => 0]);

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

    /**
     * Settle Seller Balances
     * Moves 'pending_balance' to 'available_balance' for the given user.
     */
    public function settleBalances(User $seller): void
    {
        if ($seller->pending_balance <= 0) return;

        \DB::transaction(function () use ($seller) {
            $amount = $seller->pending_balance;

            $seller->available_balance += $amount;
            $seller->pending_balance = 0;
            $seller->save();

            // Log settlement as a transaction
            $seller->transactions()->create([
                'amount' => $amount,
                'type' => 'settlement',
                'status' => 'completed',
                'description' => "Balance settlement: Escrow released to liquid balance."
            ]);
        });
    }
}
