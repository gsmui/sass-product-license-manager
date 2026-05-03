<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebhookController;

Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::post('/webhooks/stripe', [WebhookController::class, 'handleStripe']);
Route::post('/webhooks/telegram', [WebhookController::class, 'handleTelegram']);

require __DIR__.'/auth.php';
