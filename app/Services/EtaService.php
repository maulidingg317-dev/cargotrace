<?php

namespace App\Services;

use App\Enums\DelaySeverity;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Deterministic ETA / delay evaluation.
 *
 * Rule: a shipment is delayed when the effective arrival time is later than
 * the expected arrival time. Severity bands are configurable per group
 * (Group C: 0-6h LOW, >6-24h MEDIUM, >24h HIGH).
 */
class EtaService
{
    public function evaluate(Shipment $shipment, ?CarbonInterface $now = null): array
    {
        $now = $now ? Carbon::instance($now) : now();
        $expected = $shipment->expected_arrival;
        $effective = $this->effectiveArrival($shipment, $now);

        if (! $expected || ! $effective) {
            return [
                'delayed' => false,
                'delay_hours' => 0.0,
                'severity' => null,
                'effective_arrival' => $effective,
                'expected_arrival' => $expected,
            ];
        }

        $minutes = $expected->diffInMinutes($effective, false);
        if ($minutes <= 0) {
            return [
                'delayed' => false,
                'delay_hours' => 0.0,
                'severity' => null,
                'effective_arrival' => $effective,
                'expected_arrival' => $expected,
            ];
        }

        $hours = round($minutes / 60, 2);

        return [
            'delayed' => true,
            'delay_hours' => $hours,
            'severity' => $this->severityFor($hours),
            'effective_arrival' => $effective,
            'expected_arrival' => $expected,
        ];
    }

    public function severityFor(float $delayHours): DelaySeverity
    {
        $lowMax = (float) config('cargotrace.delay.low_max_hours', 6);
        $mediumMax = (float) config('cargotrace.delay.medium_max_hours', 24);

        return match (true) {
            $delayHours <= $lowMax => DelaySeverity::LOW,
            $delayHours <= $mediumMax => DelaySeverity::MEDIUM,
            default => DelaySeverity::HIGH,
        };
    }

    public function effectiveArrival(Shipment $shipment, ?CarbonInterface $now = null): ?CarbonInterface
    {
        if ($shipment->actual_arrival) {
            return $shipment->actual_arrival;
        }

        if ($shipment->estimated_arrival) {
            return $shipment->estimated_arrival;
        }

        // For shipments already moving, the current time is the best available ETA.
        if ($shipment->current_status === ShipmentStatus::IN_TRANSIT) {
            return $now ?? now();
        }

        return null;
    }

    /**
     * Recalculate and persist delay fields on the shipment.
     */
    public function refresh(Shipment $shipment, bool $save = true): array
    {
        $result = $this->evaluate($shipment);

        $shipment->delay_hours = $result['delayed'] ? $result['delay_hours'] : null;
        $shipment->delay_severity = $result['severity'];

        if ($save) {
            $shipment->saveQuietly();
        }

        return $result;
    }
}