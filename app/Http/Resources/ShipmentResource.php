<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_number' => $this->shipment_number,
            'status' => $this->current_status->value,
            'status_label' => $this->current_status->label(),
            'customer' => new UserResource($this->whenLoaded('customer')),
            'carrier' => new CarrierResource($this->whenLoaded('carrier')),
            'origin' => new LocationResource($this->whenLoaded('originLocation')),
            'destination' => new LocationResource($this->whenLoaded('destinationLocation')),
            'cargo_type' => $this->cargo_type,
            'weight_kg' => (float) $this->weight_kg,
            'volume_m3' => $this->volume_m3 !== null ? (float) $this->volume_m3 : null,
            'expected_departure' => $this->expected_departure?->toIso8601String(),
            'expected_arrival' => $this->expected_arrival?->toIso8601String(),
            'estimated_arrival' => $this->estimated_arrival?->toIso8601String(),
            'actual_departure' => $this->actual_departure?->toIso8601String(),
            'actual_arrival' => $this->actual_arrival?->toIso8601String(),
            'delay' => [
                'hours' => $this->delay_hours,
                'severity' => $this->delay_severity?->value,
                'severity_label' => $this->delay_severity?->label(),
                'is_delayed' => $this->delay_severity !== null,
            ],
            'next_statuses' => $this->nextStatuses(),
            'notes' => $this->notes,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'description' => $item->description,
                'quantity' => $item->quantity,
                'weight_kg' => $item->weight_kg !== null ? (float) $item->weight_kg : null,
            ])),
            'tracking_events' => TrackingEventResource::collection($this->whenLoaded('trackingEvents')),
            'exceptions' => ExceptionResource::collection($this->whenLoaded('exceptions')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}