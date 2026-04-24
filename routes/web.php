<?php

use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('admin/dashboard', 'admin-dashboard')
    ->middleware(['auth'])
    ->name('admin.dashboard');

Route::get('user/license/{id}', function ($id) {
    return view('user-license', ['id' => $id]);
})->middleware(['auth'])->name('user.license');

Route::view('user/docs', 'user-docs')
    ->middleware(['auth'])
    ->name('user.docs');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::post('/webhooks/stripe', [WebhookController::class, 'handleStripe'])->name('webhooks.stripe');

// API routes for testing or actual use
Route::prefix('api')->middleware('sentinel')->group(function () {
    Route::get('/test-secure', fn() => response()->json(['success' => true]));
});

require __DIR__.'/auth.php';
