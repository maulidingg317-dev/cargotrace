<?php

namespace App\Services;

use App\Enums\DelaySeverity;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
    ) {
    }

    public function listFor(
        User $user,
        array $filters = [],
        string $sort = 'created_at',
        string $direction = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        if ($user->isCustomer()) {
            $filters['customer_id'] = $user->id;
        }

        $sortable = ['shipment_number', 'current_status', 'expected_departure', 'expected_arrival', 'delay_hours', 'created_at'];
        if (! in_array($sort, $sortable, true)) {
            $sort = 'created_at';
        }
        $direction = strtolower($direction) === 'asc' ? 'asc' : 'desc';

        return Shipment::query()
            ->with(['customer', 'carrier', 'originLocation', 'destinationLocation', 'latestTrackingEvent.location'])
            ->filter($filters)
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            $shipment = Shipment::create([
                'shipment_number' => $this->generateShipmentNumber(),
                'customer_id' => $data['customer_id'],
                'carrier_id' => $data['carrier_id'],
                'origin_location_id' => $data['origin_location_id'],
                'destination_location_id' => $data['destination_location_id'],
                'cargo_type' => $data['cargo_type'],
                'weight_kg' => $data['weight_kg'],
                'volume_m3' => $data['volume_m3'] ?? null,
                'expected_departure' => $data['expected_departure'],
                'expected_arrival' => $data['expected_arrival'],
                'estimated_arrival' => $data['estimated_arrival'] ?? null,
                'current_status' => ShipmentStatus::CREATED,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] ?? [] as $item) {
                $shipment->items()->create([
                    'description' => $item['description'],
                    'quantity' => $item['quantity'] ?? 1,
                    'weight_kg' => $item['weight_kg'] ?? null,
                ]);
            }

            $shipment->trackingEvents()->create([
                'status' => ShipmentStatus::CREATED,
                'description' => 'Shipment registered in CargoTrace.',
                'location_id' => $shipment->origin_location_id,
                'latitude' => $shipment->originLocation->latitude,
                'longitude' => $shipment->originLocation->longitude,
                'occurred_at' => now(),
                'created_by' => $actor->id,
            ]);

            $this->etaService->refresh($shipment);
            $this->auditService->log($actor, 'shipment.created', $shipment, null, [
                'shipment_number' => $shipment->shipment_number,
            ]);
            $this->notificationService->shipmentCreated($shipment);

            return $shipment->refresh();
        });
    }

    public function update(Shipment $shipment, array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $before = $shipment->only(['carrier_id', 'expected_arrival', 'estimated_arrival', 'notes']);

            $shipment->fill($data);
            $shipment->save();

            if (array_key_exists('items', $data)) {
                $shipment->items()->delete();
                foreach ($data['items'] ?? [] as $item) {
                    $shipment->items()->create([
                        'description' => $item['description'],
                        'quantity' => $item['quantity'] ?? 1,
                        'weight_kg' => $item['weight_kg'] ?? null,
                    ]);
                }
            }

            $this->etaService->refresh($shipment);
            $this->auditService->log($actor, 'shipment.updated', $shipment, null, [
                'before' => $before,
                'after' => $shipment->only(array_keys($before)),
            ]);

            return $shipment->refresh();
        });
    }

    public function transition(Shipment $shipment, ShipmentStatus $target, array $context, User $actor): Shipment
    {
        if (! $shipment->canTransitionTo($target)) {
            throw ValidationException::withMessages([
                'status' => "Invalid status transition from {$shipment->current_status->value} to {$target->value}.",
            ]);
        }

        return DB::transaction(function () use ($shipment, $target, $context, $actor) {
            $from = $shipment->current_status;

            $shipment->current_status = $target;
            if ($target === ShipmentStatus::PICKED_UP && ! $shipment->actual_departure) {
                $shipment->actual_departure = now();
            }
            if ($target === ShipmentStatus::DELIVERED) {
                $shipment->actual_arrival = $context['actual_arrival'] ?? now();
            }
            $shipment->save();

            $shipment->trackingEvents()->create([
                'status' => $target,
                'description' => $context['description'] ?? "Status changed from {$from->label()} to {$target->label()}.",
                'location_id' => $context['location_id'] ?? $shipment->destination_location_id,
                'latitude' => $context['latitude'] ?? null,
                'longitude' => $context['longitude'] ?? null,
                'occurred_at' => now(),
                'created_by' => $actor->id,
            ]);

            $result = $this->etaService->refresh($shipment);
            $this->auditService->log($actor, 'shipment.status_changed', $shipment, null, [
                'from' => $from->value,
                'to' => $target->value,
            ]);
            $this->notificationService->shipmentStatusChanged($shipment, $from);

            if ($result['severity'] === DelaySeverity::HIGH) {
                $this->notificationService->delayAlert($shipment);
            }

            return $shipment->refresh();
        });
    }

    public function delete(Shipment $shipment, User $actor): void
    {
        DB::transaction(function () use ($shipment, $actor) {
            $this->auditService->log($actor, 'shipment.deleted', $shipment, null, [
                'shipment_number' => $shipment->shipment_number,
            ]);

            $shipment->delete();
        });
    }

    public function generateShipmentNumber(): string
    {
        $prefix = 'CT-SEA-AU-';
        $last = Shipment::withTrashed()
            ->where('shipment_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('shipment_number');

        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}