<?php

use App\Models\User;
use App\Models\Product;
use App\Models\License;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

Route::get('/dev-preview', function () {
    $user = User::firstOrCreate(
        ['email' => 'dev@example.com'],
        ['name' => 'Dev User', 'password' => bcrypt('password')]
    );

    Auth::login($user);

    $product = Product::firstOrCreate(['name' => 'Enterprise Suite'], ['price' => 99.99]);

    $license = License::firstOrCreate(
        ['user_id' => $user->id, 'product_id' => $product->id],
        [
            'license_key' => 'GSMS-DEBUG-KEY',
            'api_secret' => 'SEC-DEBUG-SECRET',
            'is_active' => true,
        ]
    );

    return view('dev-preview', ['license' => $license]);
});
