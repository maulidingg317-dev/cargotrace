<?php

namespace App\Enums;

enum ExceptionSeverity: string
{
    case LOW = 'LOW';
    case MEDIUM = 'MEDIUM';
    case HIGH = 'HIGH';

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::LOW => 'bg-yellow-50 text-yellow-800 ring-yellow-600/20',
            self::MEDIUM => 'bg-orange-50 text-orange-800 ring-orange-600/20',
            self::HIGH => 'bg-red-50 text-red-700 ring-red-600/20',
        };
    }
}