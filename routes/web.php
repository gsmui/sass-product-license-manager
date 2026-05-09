<?php

use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome'); // Standard blade view
});

// If you want to use the Volt landing page as a full page component at root:
// Route::get('/', App\Livewire\LandingPage::class);
// But let's stick to the existing structure if possible or use volt('landing-page')

Route::get('/cyber', function () {
    return view('landing-page-host');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::view('user/docs', 'livewire.user.docs')->name('user.docs');
    Route::view('user/licenses/{licenseId}', 'livewire.user.license-manager')->name('user.licenses');
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::view('admin/dashboard', 'livewire.admin.dashboard')->name('admin.dashboard');
    Route::view('admin/breach-logs', 'livewire.admin.breach-log-list')->name('admin.breach-logs');
});

Route::post('/webhooks/stripe', [WebhookController::class, 'handleStripe']);

// API Mock for testing
Route::middleware('sentinel')->get('/api/test-secure', fn() => response()->json(['success' => true]));

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';
