<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrackingEventTest extends TestCase
{
    use RefreshDatabase;

    private function shipment(User $customer, ShipmentStatus $status = ShipmentStatus::IN_TRANSIT): Shipment
    {
        return Shipment::factory()->create([
            'customer_id' => $customer->id,
            'current_status' => $status,
        ]);
    }

    public function test_staff_can_add_a_tracking_event_and_the_customer_is_notified(): void
    {
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();
        $shipment = $this->shipment($customer);

        Sanctum::actingAs($operator);

        $response = $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'description' => 'Vessel passed the Lombok Strait.',
            'latitude' => -8.5,
            'longitude' => 115.8,
            'occurred_at' => now()->subHour()->toIso8601String(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'IN_TRANSIT')
            ->assertJsonPath('data.is_exception', false);

        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $shipment->id,
            'description' => 'Vessel passed the Lombok Strait.',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'type' => 'tracking_event',
        ]);
    }

    public function test_tracking_events_cannot_be_earlier_than_the_latest_event(): void
    {
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();
        $shipment = $this->shipment($customer);

        Sanctum::actingAs($operator);

        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'description' => 'Latest known position.',
            'occurred_at' => now()->subHour()->toIso8601String(),
        ])->assertCreated();

        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'description' => 'Backdated position.',
            'occurred_at' => now()->subHours(3)->toIso8601String(),
        ])->assertUnprocessable()->assertJsonValidationErrors('occurred_at');
    }

    public function test_tracking_events_cannot_be_in_the_future(): void
    {
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();
        $shipment = $this->shipment($customer);

        Sanctum::actingAs($operator);

        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'description' => 'Future position.',
            'occurred_at' => now()->addHour()->toIso8601String(),
        ])->assertUnprocessable()->assertJsonValidationErrors('occurred_at');
    }

    public function test_customers_cannot_add_tracking_events(): void
    {
        $customer = User::factory()->customer()->create();
        $shipment = $this->shipment($customer);

        Sanctum::actingAs($customer);

        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'description' => 'Customer supplied event.',
        ])->assertForbidden();
    }
}