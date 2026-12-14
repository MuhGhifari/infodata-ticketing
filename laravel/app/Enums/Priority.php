<?php

namespace App\Enums;

enum Priority: string
{
    case Critical = 'P1';
    case High = 'P2';
    case Medium = 'P3';
    case Low = 'P4';

    public function label(): string
    {
        return match ($this) {
            self::Critical => 'Kritis',
            self::High => 'Tinggi',
            self::Medium => 'Sedang',
            self::Low => 'Rendah',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Critical => '#DC2626',
            self::High => '#EA580C',
            self::Medium => '#CA8A04',
            self::Low => '#64748B',
        };
    }
}
