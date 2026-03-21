<?php

namespace App\Http\Controllers;

use App\Services\AdminActionService;
use Illuminate\Http\Request;

class AdminActionController extends Controller
{
    public function __construct(protected AdminActionService $adminActionService)
    {
    }

    public function restore(int $id)
    {
        $this->adminActionService->restoreLicense($id);
        return back()->with('message', 'License restored successfully.');
    }

    public function ban(int $id)
    {
        $this->adminActionService->banUser($id);
        return back()->with('message', 'User banned and licenses terminated.');
    }
}
