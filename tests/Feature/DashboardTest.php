<?php

namespace Tests\Feature;

use App\Enums\ExceptionStatus;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_reports_the_group_kpi_from_resolved_exceptions(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();
        $shipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'current_status' => ShipmentStatus::DELIVERED,
        ]);

        ShipmentException::factory()->create([
            'shipment_id' => $shipment->id,
            'status' => ExceptionStatus::RESOLVED,
            'detected_at' => now()->subHours(10),
            'resolved_at' => now(),
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('group', 'C')
            ->assertJsonPath('kpi.unit', 'hours')
            ->assertJsonPath('kpi.sample_size', 1)
            ->assertJsonPath('kpi.value', 10);
    }

    public function test_customers_only_see_their_own_dashboard_totals(): void
    {
        $customer = User::factory()->customer()->create();
        $other = User::factory()->customer()->create();

        Shipment::factory()->create([
            'customer_id' => $customer->id,
            'current_status' => ShipmentStatus::IN_TRANSIT,
        ]);
        $foreignShipment = Shipment::factory()->create([
            'customer_id' => $other->id,
            'current_status' => ShipmentStatus::IN_TRANSIT,
        ]);

        ShipmentException::factory()->create([
            'shipment_id' => $foreignShipment->id,
            'status' => ExceptionStatus::RESOLVED,
            'detected_at' => now()->subHours(8),
            'resolved_at' => now(),
        ]);

        Sanctum::actingAs($customer);

        $this->getJson('/api/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('totals.total', 1)
            ->assertJsonPath('totals.in_transit', 1)
            ->assertJsonPath('kpi.sample_size', 0)
            ->assertJsonPath('kpi.value', null);
    }
}