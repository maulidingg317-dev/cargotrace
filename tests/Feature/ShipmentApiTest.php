<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShipmentApiTest extends TestCase
{
    use RefreshDatabase;

    private function payload(User $customer): array
    {
        return [
            'customer_id' => $customer->id,
            'carrier_id' => Carrier::factory()->create()->id,
            'origin_location_id' => Location::factory()->create()->id,
            'destination_location_id' => Location::factory()->create()->id,
            'cargo_type' => 'Consumer Electronics',
            'weight_kg' => 1200.5,
            'volume_m3' => 12.5,
            'expected_departure' => now()->addDay()->toDateTimeString(),
            'expected_arrival' => now()->addDays(5)->toDateTimeString(),
            'notes' => 'Integration test shipment',
            'items' => [
                ['description' => 'Smartphones', 'quantity' => 10, 'weight_kg' => 55.5],
            ],
        ];
    }

    public function test_staff_can_create_a_shipment_with_an_initial_tracking_event(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/shipments', $this->payload($customer));

        $response->assertCreated()
            ->assertJsonPath('data.status', 'CREATED')
            ->assertJsonPath('data.shipment_number', 'CT-SEA-AU-0001')
            ->assertJsonPath('data.customer.id', $customer->id);

        $this->assertDatabaseCount('shipments', 1);
        $this->assertDatabaseCount('tracking_events', 1);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'type' => 'shipment_created',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'shipment.created']);
    }

    public function test_customers_cannot_create_shipments(): void
    {
        $customer = User::factory()->customer()->create();

        Sanctum::actingAs($customer);

        $this->postJson('/api/shipments', $this->payload($customer))->assertForbidden();

        $this->assertDatabaseCount('shipments', 0);
    }

    public function test_arrival_must_be_after_departure(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();

        $payload = $this->payload($customer);
        $payload['expected_arrival'] = now()->toDateTimeString();

        Sanctum::actingAs($admin);

        $this->postJson('/api/shipments', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('expected_arrival');
    }

    public function test_shipments_can_be_filtered_and_paginated(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();

        Shipment::factory()->count(2)->create([
            'customer_id' => $customer->id,
            'current_status' => ShipmentStatus::IN_TRANSIT,
        ]);
        Shipment::factory()->create([
            'customer_id' => $customer->id,
            'current_status' => ShipmentStatus::DELIVERED,
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/shipments?status=IN_TRANSIT&per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.per_page', 1);
    }

    public function test_customers_only_see_their_own_shipments(): void
    {
        User::factory()->admin()->create();
        User::factory()->operator()->create();

        $owner = User::factory()->customer()->create();
        $other = User::factory()->customer()->create();

        $ownedShipment = Shipment::factory()->create(['customer_id' => $owner->id]);
        Shipment::factory()->create(['customer_id' => $other->id]);

        Sanctum::actingAs($owner);

        $this->getJson('/api/shipments')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownedShipment->id);

        $this->getJson("/api/shipments/{$ownedShipment->id}")->assertOk();

        $foreign = Shipment::where('customer_id', $other->id)->firstOrFail();
        $this->getJson("/api/shipments/{$foreign->id}")->assertForbidden();
    }

    public function test_staff_can_update_a_shipment_but_customers_cannot(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id]);

        Sanctum::actingAs($customer);
        $this->patchJson("/api/shipments/{$shipment->id}", ['notes' => 'Customer edit'])
            ->assertForbidden();

        Sanctum::actingAs($admin);
        $this->patchJson("/api/shipments/{$shipment->id}", ['notes' => 'Operator edit'])
            ->assertOk()
            ->assertJsonPath('data.notes', 'Operator edit');
    }

    public function test_only_administrators_can_delete_shipments(): void
    {
        $operator = User::factory()->operator()->create();
        $admin = User::factory()->admin()->create();
        $shipment = Shipment::factory()->create();

        Sanctum::actingAs($operator);
        $this->deleteJson("/api/shipments/{$shipment->id}")->assertForbidden();

        Sanctum::actingAs($admin);
        $this->deleteJson("/api/shipments/{$shipment->id}")->assertNoContent();

        $this->assertSoftDeleted($shipment);
    }
}