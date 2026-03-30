<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::post('webhooks/stripe', [\App\Http\Controllers\WebhookController::class, 'handleStripe']);
Route::post('webhooks/telegram', [\App\Http\Controllers\WebhookController::class, 'handleTelegram']);

require __DIR__.'/auth.php';
