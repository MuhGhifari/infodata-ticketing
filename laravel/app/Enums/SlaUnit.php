<?php

namespace App\Enums;

enum SlaUnit: string
{
    case Hours = 'hours';
    case BusinessDays = 'business_days';

    public function label(): string
    {
        return match ($this) {
            self::Hours => 'jam (24/7)',
            self::BusinessDays => 'hari kerja',
        };
    }
}
