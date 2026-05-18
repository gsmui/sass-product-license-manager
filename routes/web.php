<?php

use App\Http\Controllers\AdminActionController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

// Landing Page
Route::view('/', 'welcome');

// User Dashboard & Docs
Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::view('profile', 'profile')->name('profile');

    Volt::route('license-manager/{licenseId}', 'user.license-manager')->name('license.manager');
    Volt::route('docs', 'user.docs')->name('docs');
});

// Admin Command Center
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Volt::route('dashboard', 'admin.dashboard')->name('admin.dashboard');
    Volt::route('breach-logs', 'admin.breach-log-list')->name('admin.breach-logs');
    Volt::route('sellers', 'admin.seller-manager')->name('admin.sellers');
    Volt::route('users', 'admin.user-manager')->name('admin.users');

    Route::post('settlement/{seller}', [AdminActionController::class, 'settle'])->name('admin.settle');
});

// Webhooks
Route::post('webhooks/stripe', [WebhookController::class, 'handleStripe'])->name('webhook.stripe');
Route::post('webhooks/telegram', [WebhookController::class, 'handleTelegram'])->name('webhook.telegram');

// API Validation (Protected by Sentinel)
Route::middleware('sentinel')->prefix('v1')->group(function () {
    Route::get('validate', function () {
        return response()->json(['status' => 'success', 'message' => 'License integrity verified.']);
    });
});

require __DIR__.'/auth.php';
