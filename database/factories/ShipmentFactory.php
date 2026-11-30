<?php

namespace Database\Factories;

use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Shipment>
 */
class ShipmentFactory extends Factory
{
    protected $model = Shipment::class;

    public function definition(): array
    {
        $departure = Carbon::now()->subDays(fake()->numberBetween(2, 25));
        $arrival = $departure->copy()->addDays(fake()->numberBetween(3, 18));

        return [
            'shipment_number' => strtoupper(fake()->unique()->numerify('CT-SEA-AU-####')),
            'customer_id' => User::factory()->customer(),
            'carrier_id' => Carrier::factory(),
            'origin_location_id' => Location::factory(),
            'destination_location_id' => Location::factory(),
            'cargo_type' => fake()->randomElement([
                'Consumer Electronics',
                'Refrigerated Food',
                'Machinery Parts',
                'Garment & Textiles',
                'Automotive Parts',
                'Construction Materials',
                'Medical Supplies',
            ]),
            'weight_kg' => fake()->randomFloat(2, 150, 25000),
            'volume_m3' => fake()->randomFloat(3, 1, 60),
            'expected_departure' => $departure,
            'expected_arrival' => $arrival,
            'estimated_arrival' => $arrival->copy()->addHours(fake()->numberBetween(-12, 48)),
            'actual_departure' => null,
            'actual_arrival' => null,
            'current_status' => ShipmentStatus::CREATED,
            'delay_hours' => null,
            'delay_severity' => null,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}