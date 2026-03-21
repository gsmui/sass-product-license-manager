<?php

namespace App\Services;

use App\Models\User;
use App\Models\License;
use Illuminate\Support\Facades\Log;

class AdminActionService
{
    public function restoreLicense(int $licenseId): bool
    {
        $license = License::find($licenseId);
        if ($license) {
            $license->update(['is_active' => true]);
            Log::info("License {$licenseId} restored by Admin.");
            return true;
        }
        return false;
    }

    public function banUser(int $userId): bool
    {
        $user = User::find($userId);
        if ($user) {
            $user->update(['status' => 'banned']);
            $user->licenses()->update(['is_active' => false]);
            Log::info("User {$userId} banned and licenses terminated by Admin.");
            return true;
        }
        return false;
    }
}
