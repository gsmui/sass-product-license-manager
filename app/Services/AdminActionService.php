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

    public function restoreLicense(int $id): void
    {
        $license = License::findOrFail($id);
        $license->update([
            'is_active' => true,
            'mismatch_count' => 0,
        ]);
    }

    public function banUser(int $id): void
    {
        $user = User::findOrFail($id);
        $user->update(['status' => 'suspended']);
        $user->licenses()->update(['is_active' => false]);
    }

    public function killAllUserLicenses(int $userId): void
    {
        $user = User::findOrFail($userId);
        $user->licenses()->update(['is_active' => false]);
    }
}
