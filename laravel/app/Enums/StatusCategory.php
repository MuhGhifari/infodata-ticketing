<?php

namespace App\Enums;

enum StatusCategory: string
{
    case Open = 'open';
    case Active = 'active';
    case Paused = 'paused';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Belum dikerjakan',
            self::Active => 'Sedang dikerjakan',
            self::Paused => 'Menunggu',
            self::Done => 'Selesai',
        };
    }

    public function defaultColor(): string
    {
        return match ($this) {
            self::Open => '#3B82F6',
            self::Active => '#F59E0B',
            self::Paused => '#64748B',
            self::Done => '#16A34A',
        };
    }

    public function pausesSla(): bool
    {
        return $this === self::Paused;
    }

    /**
     * Paused needs a reason, Done needs a resolution note.
     */
    public function requiresReason(): bool
    {
        return $this === self::Paused || $this === self::Done;
    }
}
