<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\License;
use App\Services\AdminActionService;
use Illuminate\Http\Request;

class AdminActionController extends Controller
{
    public function __construct(protected AdminActionService $service)
    {
    }

    public function toggleUserAccess(User $user)
    {
        $this->service->toggleAccess($user);
        return back()->with('status', 'User access toggled.');
    }

    public function settleUserBalance(User $user)
    {
        $result = $this->service->settleBalances($user);
        if ($result['success']) {
            return back()->with('status', "Settlement successful: \${$result['amount']} moved to available.");
        }
        return back()->withErrors(['error' => $result['error']]);
    }

    public function processPayout(User $user)
    {
        $result = $this->service->releaseSettlement($user);
        if ($result['success']) {
            return back()->with('status', "Payout processed: \${$result['amount']} sent.");
        }
        return back()->withErrors(['error' => $result['error']]);
    }
}
