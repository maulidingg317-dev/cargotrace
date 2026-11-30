<?php

namespace App\Models;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentException extends Model
{
    use HasFactory;

    protected $fillable = [
        'shipment_id',
        'type',
        'severity',
        'status',
        'description',
        'detected_at',
        'resolved_at',
        'created_by',
        'resolved_by',
    ];

    protected $casts = [
        'type' => ExceptionType::class,
        'severity' => ExceptionSeverity::class,
        'status' => ExceptionStatus::class,
        'detected_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', ['OPEN', 'INVESTIGATING']);
    }

    public function resolutionHours(): ?float
    {
        if (! $this->resolved_at) {
            return null;
        }

        return round($this->detected_at->diffInMinutes($this->resolved_at) / 60, 2);
    }
}