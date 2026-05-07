<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\License;
use App\Models\User;
use App\Models\Product;

$user = User::first() ?: User::create(['name' => 'Test', 'email' => 'test@example.com', 'password' => 'pass']);
$product = Product::first() ?: Product::create(['name' => 'Test', 'price' => 10]);

$l = License::create([
    'product_id' => $product->id,
    'user_id' => $user->id,
    'license_key' => 'LIC-TINKER',
    'api_secret' => 'SEC-TINKER',
    'is_active' => true
]);
echo "Created Key (should be GSMS-): " . $l->license_key . "\n";

$f = License::where('license_key', 'GSMS-TINKER')->first();
echo "Found by GSMS- prefix: " . ($f ? "YES" : "NO") . "\n";

$f2 = License::where('license_key', 'LIC-TINKER')->first();
echo "Found by LIC- prefix: " . ($f2 ? "YES" : "NO") . "\n";
