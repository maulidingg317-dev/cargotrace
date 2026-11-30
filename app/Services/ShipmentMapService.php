<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;

class ShipmentMapService
{
    /**
     * Snapshot of every active shipment that has a geolocated latest event.
     *
     * @return array{generated_at: string, count: int, counts: array<string, int>, markers: array<int, array<string, mixed>>}
     */
    public function snapshot(User $user): array
    {
        $shipments = Shipment::query()
            ->with(['carrier', 'originLocation', 'destinationLocation', 'latestTrackingEvent.location'])
            ->withCount('openExceptions')
            ->where('current_status', '!=', ShipmentStatus::DELIVERED)
            ->when($user->isCustomer(), fn ($query) => $query->where('customer_id', $user->id))
            ->orderBy('expected_arrival')
            ->get()
            ->filter(fn (Shipment $shipment) => $shipment->latestTrackingEvent?->latitude !== null
                && $shipment->latestTrackingEvent?->longitude !== null)
            ->values();

        $markers = $shipments->map(function (Shipment $shipment) {
            $event = $shipment->latestTrackingEvent;

            return [
                'id' => $shipment->id,
                'number' => $shipment->shipment_number,
                'url' => route('shipments.show', $shipment),
                'status' => $shipment->current_status->value,
                'status_label' => $shipment->current_status->label(),
                'carrier' => $shipment->carrier?->name,
                'origin' => $shipment->originLocation?->city ?? $shipment->originLocation?->name,
                'destination' => $shipment->destinationLocation?->city ?? $shipment->destinationLocation?->name,
                'severity' => $shipment->delay_severity?->value,
                'delay_hours' => $shipment->delay_hours,
                'open_exceptions' => (int) $shipment->open_exceptions_count,
                'lat' => (float) $event->latitude,
                'lng' => (float) $event->longitude,
                'last_event' => [
                    'status' => $event->status->label(),
                    'description' => $event->description,
                    'location' => $event->location?->name,
                    'occurred_at' => $event->occurred_at?->toIso8601String(),
                ],
            ];
        })->all();

        $counts = $shipments->countBy(fn (Shipment $shipment) => $shipment->delay_severity?->value ?? 'ON_TIME');

        return [
            'generated_at' => now()->toIso8601String(),
            'count' => $shipments->count(),
            'counts' => [
                'total' => $shipments->count(),
                'ON_TIME' => (int) ($counts['ON_TIME'] ?? 0),
                'LOW' => (int) ($counts['LOW'] ?? 0),
                'MEDIUM' => (int) ($counts['MEDIUM'] ?? 0),
                'HIGH' => (int) ($counts['HIGH'] ?? 0),
            ],
            'markers' => $markers,
        ];
    }
}
