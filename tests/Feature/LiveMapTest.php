<?php

namespace Tests\Feature;

use App\Enums\DelaySeverity;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_open_the_live_map(): void
    {
        $this->get('/map')->assertRedirect('/login');
        $this->getJson('/map/data')->assertUnauthorized();
    }

    public function test_the_map_plots_only_active_shipments_at_their_latest_event(): void
    {
        $admin = User::factory()->admin()->create();

        $active = Shipment::factory()->create([
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'delay_severity' => DelaySeverity::HIGH,
            'delay_hours' => 30.5,
        ]);
        TrackingEvent::factory()->create([
            'shipment_id' => $active->id,
            'status' => ShipmentStatus::IN_TRANSIT,
            'description' => 'First leg',
            'latitude' => -6.1,
            'longitude' => 106.8,
            'occurred_at' => now()->subHours(6),
        ]);
        TrackingEvent::factory()->create([
            'shipment_id' => $active->id,
            'status' => ShipmentStatus::IN_TRANSIT,
            'description' => 'Latest leg',
            'latitude' => -7.2,
            'longitude' => 112.7,
            'occurred_at' => now()->subHour(),
        ]);

        $withoutCoordinates = Shipment::factory()->create(['current_status' => ShipmentStatus::BOOKED]);
        TrackingEvent::factory()->create([
            'shipment_id' => $withoutCoordinates->id,
            'status' => ShipmentStatus::BOOKED,
        ]);

        $delivered = Shipment::factory()->create(['current_status' => ShipmentStatus::DELIVERED]);
        TrackingEvent::factory()->create([
            'shipment_id' => $delivered->id,
            'status' => ShipmentStatus::DELIVERED,
            'latitude' => -7.2,
            'longitude' => 112.7,
        ]);

        $this->actingAs($admin)->get('/map')->assertOk()->assertSee('live-map');

        $response = $this->actingAs($admin)->getJson('/map/data')
            ->assertOk()
            ->assertJsonCount(1, 'markers')
            ->assertJsonPath('markers.0.number', $active->shipment_number)
            ->assertJsonPath('markers.0.last_event.description', 'Latest leg')
            ->assertJsonPath('markers.0.severity', 'HIGH')
            ->assertJsonPath('counts.total', 1)
            ->assertJsonPath('counts.HIGH', 1);
    }

    public function test_customers_only_receive_their_own_shipments(): void
    {
        $customer = User::factory()->customer()->create();
        $other = User::factory()->customer()->create();

        $mine = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'current_status' => ShipmentStatus::IN_TRANSIT,
        ]);
        TrackingEvent::factory()->create([
            'shipment_id' => $mine->id,
            'latitude' => -33.9,
            'longitude' => 151.2,
        ]);

        $foreign = Shipment::factory()->create([
            'customer_id' => $other->id,
            'current_status' => ShipmentStatus::IN_TRANSIT,
        ]);
        TrackingEvent::factory()->create([
            'shipment_id' => $foreign->id,
            'latitude' => -31.9,
            'longitude' => 115.9,
        ]);

        $this->actingAs($customer)->getJson('/map/data')
            ->assertOk()
            ->assertJsonCount(1, 'markers')
            ->assertJsonPath('markers.0.number', $mine->shipment_number);
    }
}
