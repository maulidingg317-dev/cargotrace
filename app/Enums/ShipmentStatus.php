<?php

namespace App\Enums;

enum ShipmentStatus: string
{
    case CREATED = 'CREATED';
    case BOOKED = 'BOOKED';
    case PICKED_UP = 'PICKED_UP';
    case IN_TRANSIT = 'IN_TRANSIT';
    case DELIVERED = 'DELIVERED';

    public function label(): string
    {
        return match ($this) {
            self::CREATED => 'Created',
            self::BOOKED => 'Booked',
            self::PICKED_UP => 'Picked Up',
            self::IN_TRANSIT => 'In Transit',
            self::DELIVERED => 'Delivered',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::CREATED => 'bg-slate-100 text-slate-700 ring-slate-600/20',
            self::BOOKED => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::PICKED_UP => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            self::IN_TRANSIT => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            self::DELIVERED => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        };
    }

    public function isTerminal(): bool
    {
        return $this === self::DELIVERED;
    }
}