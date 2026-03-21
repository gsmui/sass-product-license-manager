<?php

namespace Database\Factories;

use App\Models\License;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LicenseFactory extends Factory
{
    protected $model = License::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'product_id' => Product::factory(),
            'license_key' => 'LIC-' . $this->faker->unique()->bothify('????-####-????'),
            'api_secret' => 'SEC-' . $this->faker->unique()->sha256,
            'is_active' => true,
        ];
    }
}
