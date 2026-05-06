<?php

use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

// Webhooks
Route::post('webhooks/stripe', [WebhookController::class, 'handleStripe']);
Route::post('webhooks/telegram', [WebhookController::class, 'handleTelegram']);

// Admin Routes
Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('dashboard', 'admin.dashboard')->name('dashboard');
    Route::view('breach-logs', 'admin.breach-logs')->name('breach-logs');
    Route::view('users', 'admin.users')->name('users');
    Route::view('sellers', 'admin.sellers')->name('sellers');
});

// User Routes
Route::middleware(['auth', 'verified'])->prefix('user')->name('user.')->group(function () {
    Route::get('license/{id}', function($id) {
        return view('user-license', ['id' => $id]);
    })->name('license-manager');
    Route::view('docs', 'user-docs')->name('docs');
});

require __DIR__.'/auth.php';
