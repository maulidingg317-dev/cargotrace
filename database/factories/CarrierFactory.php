<?php

namespace Database\Factories;

use App\Models\Carrier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Carrier>
 */
class CarrierFactory extends Factory
{
    protected $model = Carrier::class;

    public function definition(): array
    {
        $code = strtoupper(fake()->unique()->bothify('??##'));

        return [
            'name' => fake()->company().' Shipping',
            'code' => $code,
            'contact_email' => strtolower($code).'@example.test',
            'tracking_url' => 'https://'.strtolower($code).'.example.test/track',
            'is_active' => true,
        ];
    }
}