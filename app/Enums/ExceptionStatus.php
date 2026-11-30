<?php

namespace App\Enums;

enum ExceptionStatus: string
{
    case OPEN = 'OPEN';
    case INVESTIGATING = 'INVESTIGATING';
    case RESOLVED = 'RESOLVED';

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::OPEN => 'bg-red-50 text-red-700 ring-red-600/20',
            self::INVESTIGATING => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            self::RESOLVED => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        };
    }
}