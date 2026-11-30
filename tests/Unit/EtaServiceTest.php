<?php

namespace Tests\Unit;

use App\Enums\DelaySeverity;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Services\EtaService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Group C delay bands: 0-6h LOW, >6-24h MEDIUM, >24h HIGH.
 */
class EtaServiceTest extends TestCase
{
    private function evaluate(
        Carbon $expected,
        ?Carbon $estimated,
        ?Carbon $actual = null,
        ShipmentStatus $status = ShipmentStatus::IN_TRANSIT,
        ?Carbon $now = null
    ): array {
        $shipment = new Shipment([
            'expected_arrival' => $expected,
            'estimated_arrival' => $estimated,
            'actual_arrival' => $actual,
            'current_status' => $status,
        ]);

        return app(EtaService::class)->evaluate($shipment, $now);
    }

    public function test_on_time_and_early_shipments_are_not_delayed(): void
    {
        $expected = Carbon::parse('2026-06-01 12:00:00');

        $onTime = $this->evaluate($expected, $expected->copy());
        $this->assertFalse($onTime['delayed']);
        $this->assertNull($onTime['severity']);

        $early = $this->evaluate($expected, $expected->copy()->subHours(4));
        $this->assertFalse($early['delayed']);
        $this->assertNull($early['severity']);
    }

    public function test_delay_severity_follows_the_configured_bands(): void
    {
        $expected = Carbon::parse('2026-06-01 12:00:00');

        $cases = [
            [1, 0.02, DelaySeverity::LOW],
            [360, 6.0, DelaySeverity::LOW],
            [361, 6.02, DelaySeverity::MEDIUM],
            [1440, 24.0, DelaySeverity::MEDIUM],
            [1441, 24.02, DelaySeverity::HIGH],
        ];

        foreach ($cases as [$minutes, $hours, $severity]) {
            $result = $this->evaluate($expected, $expected->copy()->addMinutes($minutes));

            $this->assertTrue($result['delayed'], "Delay of {$minutes} minutes should be flagged.");
            $this->assertSame($hours, $result['delay_hours'], "Delay of {$minutes} minutes has wrong hours.");
            $this->assertSame($severity, $result['severity'], "Delay of {$minutes} minutes has wrong severity.");
        }
    }

    public function test_actual_arrival_takes_precedence_over_estimate(): void
    {
        $expected = Carbon::parse('2026-06-01 12:00:00');

        $result = $this->evaluate(
            $expected,
            $expected->copy()->addHours(48),
            $expected->copy()->addHours(2),
            ShipmentStatus::DELIVERED
        );

        $this->assertTrue($result['delayed']);
        $this->assertSame(2.0, $result['delay_hours']);
        $this->assertSame(DelaySeverity::LOW, $result['severity']);
    }

    public function test_in_transit_shipments_fall_back_to_the_current_time(): void
    {
        $now = Carbon::parse('2026-06-01 12:00:00');

        $result = $this->evaluate($now->copy()->subHours(3), null, null, ShipmentStatus::IN_TRANSIT, $now);

        $this->assertTrue($result['delayed']);
        $this->assertSame(3.0, $result['delay_hours']);
        $this->assertSame(DelaySeverity::LOW, $result['severity']);
    }

    public function test_shipments_without_an_eta_are_not_delayed(): void
    {
        $now = Carbon::parse('2026-06-01 12:00:00');

        $result = $this->evaluate($now->copy()->subDay(), null, null, ShipmentStatus::BOOKED, $now);

        $this->assertFalse($result['delayed']);
        $this->assertNull($result['severity']);
        $this->assertSame(0.0, $result['delay_hours']);
    }
}