<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShipmentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function shipment(array $attributes = []): Shipment
    {
        return Shipment::factory()->create(array_merge([
            'current_status' => ShipmentStatus::CREATED,
            'expected_departure' => now()->addDay(),
            'expected_arrival' => now()->addDays(5),
            'estimated_arrival' => now()->addDays(5),
        ], $attributes));
    }

    public function test_shipment_moves_through_the_full_lifecycle(): void
    {
        $admin = User::factory()->admin()->create();
        $shipment = $this->shipment();

        Sanctum::actingAs($admin);

        foreach (['BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'] as $status) {
            $this->postJson("/api/shipments/{$shipment->id}/status", ['status' => $status])
                ->assertOk()
                ->assertJsonPath('data.status', $status);
        }

        $shipment->refresh();

        $this->assertSame(ShipmentStatus::DELIVERED, $shipment->current_status);
        $this->assertNotNull($shipment->actual_departure);
        $this->assertNotNull($shipment->actual_arrival);
        $this->assertSame(4, $shipment->trackingEvents()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'shipment.status_changed']);

        $this->postJson("/api/shipments/{$shipment->id}/status", ['status' => 'BOOKED'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_shipments_cannot_skip_lifecycle_states(): void
    {
        $admin = User::factory()->admin()->create();
        $shipment = $this->shipment();

        Sanctum::actingAs($admin);

        $this->postJson("/api/shipments/{$shipment->id}/status", ['status' => 'DELIVERED'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_customers_cannot_change_shipment_status(): void
    {
        $customer = User::factory()->customer()->create();
        $shipment = $this->shipment(['customer_id' => $customer->id]);

        Sanctum::actingAs($customer);

        $this->postJson("/api/shipments/{$shipment->id}/status", ['status' => 'BOOKED'])
            ->assertForbidden();
    }
}