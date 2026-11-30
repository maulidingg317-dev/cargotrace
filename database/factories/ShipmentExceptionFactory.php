<?php

namespace Database\Factories;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Models\Shipment;
use App\Models\ShipmentException;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ShipmentException>
 */
class ShipmentExceptionFactory extends Factory
{
    protected $model = ShipmentException::class;

    public function definition(): array
    {
        return [
            'shipment_id' => Shipment::factory(),
            'type' => ExceptionType::DOCUMENTATION_ISSUE,
            'severity' => ExceptionSeverity::MEDIUM,
            'status' => ExceptionStatus::OPEN,
            'description' => fake()->sentence(),
            'detected_at' => now()->subHours(12),
            'resolved_at' => null,
            'created_by' => null,
            'resolved_by' => null,
        ];
    }

    public function resolved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ExceptionStatus::RESOLVED,
            'resolved_at' => now()->subHours(6),
        ]);
    }
}