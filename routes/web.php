<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'livewire.landing-page');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::post('/webhooks/stripe', [App\Http\Controllers\WebhookController::class, 'handleStripe']);

require __DIR__.'/auth.php';
