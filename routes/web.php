<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

use Livewire\Volt\Volt;

Volt::route('/admin/dashboard', 'admin.dashboard');
Volt::route('/user/docs', 'user.docs');
Route::get('/user/license/{id}', function ($id) {
    return view('user-license', ['id' => $id]);
});

use App\Http\Controllers\WebhookController;
Route::post('/webhooks/stripe', [WebhookController::class, 'handleStripe']);

Volt::route('/admin/breach-logs', 'admin.breach-log-list');
Volt::route('/admin/sellers', 'admin.seller-manager');

use App\Http\Controllers\AdminActionController;
Route::post('/admin/restore/{id}', [AdminActionController::class, 'restore'])->name('admin.restore');
Route::post('/admin/ban/{id}', [AdminActionController::class, 'ban'])->name('admin.ban');
