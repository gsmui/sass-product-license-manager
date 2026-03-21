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
