<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Location>
 */
class LocationFactory extends Factory
{
    protected $model = Location::class;

    public function definition(): array
    {
        return [
            'name' => fake()->city().' Port',
            'code' => strtoupper(fake()->unique()->bothify('??###')),
            'city' => fake()->city(),
            'country' => fake()->country(),
            'type' => fake()->randomElement(['port', 'airport', 'warehouse', 'city']),
            'latitude' => fake()->latitude(-45, 60),
            'longitude' => fake()->longitude(-180, 180),
        ];
    }
}