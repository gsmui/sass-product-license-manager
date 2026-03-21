<?php

use App\Http\Controllers\AdminActionController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

// Root Route - Landing Page
Volt::route('/', 'landing-page');

// Admin Routes
Volt::route('/admin/dashboard', 'admin.dashboard');
Volt::route('/admin/breach-logs', 'admin.breach-log-list');
Volt::route('/admin/sellers', 'admin.seller-manager');

Route::post('/admin/restore/{id}', [AdminActionController::class, 'restore'])->name('admin.restore');
Route::post('/admin/ban/{id}', [AdminActionController::class, 'ban'])->name('admin.ban');

// User Routes
Volt::route('/user/docs', 'user.docs');
Route::get('/user/license/{id}', function ($id) {
    return view('user-license', ['id' => $id]);
});

// Webhooks
Route::post('/webhooks/stripe', [WebhookController::class, 'handleStripe']);
