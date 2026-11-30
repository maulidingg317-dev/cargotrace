<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
    ) {
    }

    public function addEvent(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        $occurredAt = isset($data['occurred_at']) ? Carbon::parse($data['occurred_at']) : now();

        $latest = $shipment->trackingEvents()->orderByDesc('occurred_at')->orderByDesc('id')->first();
        if ($latest && $occurredAt->lt($latest->occurred_at)) {
            throw ValidationException::withMessages([
                'occurred_at' => 'The event time cannot be earlier than the latest tracking event ('.$latest->occurred_at->toDateTimeString().').',
            ]);
        }

        $locationId = $data['location_id'] ?? null;
        $latitude = $data['latitude'] ?? null;
        $longitude = $data['longitude'] ?? null;

        if ($locationId && ($latitude === null || $longitude === null)) {
            $location = Location::find($locationId);
            $latitude ??= $location?->latitude;
            $longitude ??= $location?->longitude;
        }

        return DB::transaction(function () use ($shipment, $data, $actor, $occurredAt, $locationId, $latitude, $longitude) {
            $event = $shipment->trackingEvents()->create([
                'status' => $shipment->current_status,
                'description' => $data['description'] ?? null,
                'location_id' => $locationId,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'occurred_at' => $occurredAt,
                'is_exception' => (bool) ($data['is_exception'] ?? false),
                'created_by' => $actor->id,
            ]);

            $this->auditService->log($actor, 'tracking.added', $event, null, [
                'shipment_number' => $shipment->shipment_number,
                'occurred_at' => $event->occurred_at->toDateTimeString(),
                'is_exception' => $event->is_exception,
            ]);

            $this->notificationService->notify(
                $shipment->customer,
                'tracking_event',
                'New tracking update',
                "New tracking event on shipment {$shipment->shipment_number}: ".($event->description ?: $event->status->label()).'.',
                $shipment
            );

            if ($event->is_exception) {
                $this->notificationService->notifyStaff(
                    'tracking_exception',
                    'Exception-style tracking event',
                    "An exception-style event was recorded on shipment {$shipment->shipment_number}.",
                    $shipment
                );
            }

            return $event;
        });
    }
}