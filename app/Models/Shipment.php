<?php

namespace App\Models;

use App\Enums\DelaySeverity;
use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'shipment_number',
        'customer_id',
        'carrier_id',
        'origin_location_id',
        'destination_location_id',
        'cargo_type',
        'weight_kg',
        'volume_m3',
        'expected_departure',
        'expected_arrival',
        'estimated_arrival',
        'actual_departure',
        'actual_arrival',
        'current_status',
        'delay_hours',
        'delay_severity',
        'notes',
    ];

    protected $casts = [
        'current_status' => ShipmentStatus::class,
        'delay_severity' => DelaySeverity::class,
        'expected_departure' => 'datetime',
        'expected_arrival' => 'datetime',
        'estimated_arrival' => 'datetime',
        'actual_departure' => 'datetime',
        'actual_arrival' => 'datetime',
        'weight_kg' => 'decimal:2',
        'volume_m3' => 'decimal:3',
        'delay_hours' => 'float',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function originLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_location_id');
    }

    public function destinationLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('occurred_at')->orderBy('id');
    }

    public function latestTrackingEvent(): HasOne
    {
        return $this->hasOne(TrackingEvent::class)->latestOfMany('occurred_at');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)->orderByDesc('detected_at');
    }

    public function openExceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)
            ->whereIn('status', ['OPEN', 'INVESTIGATING'])
            ->orderByDesc('detected_at');
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $q->where(function (Builder $inner) use ($term) {
                    $inner->where('shipment_number', 'like', "%{$term}%")
                        ->orWhere('notes', 'like', "%{$term}%")
                        ->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'like', "%{$term}%"));
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('current_status', $status))
            ->when($filters['carrier_id'] ?? null, fn (Builder $q, $id) => $q->where('carrier_id', $id))
            ->when($filters['origin_location_id'] ?? null, fn (Builder $q, $id) => $q->where('origin_location_id', $id))
            ->when($filters['destination_location_id'] ?? null, fn (Builder $q, $id) => $q->where('destination_location_id', $id))
            ->when($filters['date_from'] ?? null, fn (Builder $q, string $date) => $q->whereDate('expected_departure', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $q, string $date) => $q->whereDate('expected_departure', '<=', $date))
            ->when(! empty($filters['delayed']), fn (Builder $q) => $q->whereNotNull('delay_severity'))
            ->when($filters['customer_id'] ?? null, fn (Builder $q, $id) => $q->where('customer_id', $id));
    }

    public function nextStatuses(): array
    {
        $transitions = config('cargotrace.status_transitions', []);

        return $transitions[$this->current_status->value] ?? [];
    }

    public function canTransitionTo(ShipmentStatus $status): bool
    {
        return in_array($status->value, $this->nextStatuses(), true);
    }

    public function isDelayed(): bool
    {
        return $this->delay_severity !== null;
    }

    public function currentLocation(): ?Location
    {
        return $this->latestTrackingEvent?->location;
    }
}