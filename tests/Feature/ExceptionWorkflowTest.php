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

class ExceptionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function shipment(User $customer): Shipment
    {
        return Shipment::factory()->create([
            'customer_id' => $customer->id,
            'current_status' => ShipmentStatus::IN_TRANSIT,
        ]);
    }

    public function test_staff_can_report_an_exception_and_notifications_are_sent(): void
    {
        $admin = User::factory()->admin()->create();
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();
        $shipment = $this->shipment($customer);

        Sanctum::actingAs($admin);

        $response = $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'type' => 'DOCUMENTATION_ISSUE',
            'severity' => 'HIGH',
            'description' => 'Certificate of origin is missing.',
            'detected_at' => now()->subHours(2)->toIso8601String(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.type', 'DOCUMENTATION_ISSUE')
            ->assertJsonPath('data.status', 'OPEN');

        $this->assertDatabaseHas('shipment_exceptions', [
            'shipment_id' => $shipment->id,
            'status' => 'OPEN',
            'created_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $shipment->id,
            'is_exception' => true,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'type' => 'exception_opened',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $operator->id,
            'type' => 'exception_opened',
        ]);
    }

    public function test_exception_can_be_investigated_and_resolved(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();
        $shipment = $this->shipment($customer);

        $exception = ShipmentException::factory()->create([
            'shipment_id' => $shipment->id,
            'status' => ExceptionStatus::OPEN,
            'detected_at' => now()->subHours(2),
        ]);

        Sanctum::actingAs($admin);

        $this->patchJson("/api/exceptions/{$exception->id}", ['status' => 'INVESTIGATING'])
            ->assertOk()
            ->assertJsonPath('data.status', 'INVESTIGATING');

        $this->patchJson("/api/exceptions/{$exception->id}", ['status' => 'RESOLVED'])
            ->assertOk()
            ->assertJsonPath('data.status', 'RESOLVED');

        $exception->refresh();

        $this->assertSame(ExceptionStatus::RESOLVED, $exception->status);
        $this->assertNotNull($exception->resolved_at);
        $this->assertSame($admin->id, $exception->resolved_by);
        $this->assertNotNull($exception->resolutionHours());
    }

    public function test_resolved_exceptions_are_immutable(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();
        $shipment = $this->shipment($customer);

        $exception = ShipmentException::factory()->resolved()->create([
            'shipment_id' => $shipment->id,
            'detected_at' => now()->subHours(10),
            'resolved_at' => now()->subHours(2),
        ]);

        Sanctum::actingAs($admin);

        $this->patchJson("/api/exceptions/{$exception->id}", ['description' => 'Late edit'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_invalid_exception_transitions_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();
        $shipment = $this->shipment($customer);

        $exception = ShipmentException::factory()->create([
            'shipment_id' => $shipment->id,
            'status' => ExceptionStatus::INVESTIGATING,
        ]);

        Sanctum::actingAs($admin);

        $this->patchJson("/api/exceptions/{$exception->id}", ['status' => 'OPEN'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_customers_cannot_update_exceptions_on_their_shipments(): void
    {
        $customer = User::factory()->customer()->create();
        $shipment = $this->shipment($customer);

        $exception = ShipmentException::factory()->create([
            'shipment_id' => $shipment->id,
        ]);

        Sanctum::actingAs($customer);

        $this->patchJson("/api/exceptions/{$exception->id}", ['status' => 'INVESTIGATING'])
            ->assertForbidden();
    }
}