<?php

namespace App\Enums;

enum SlaState: string
{
    case OnTrack = 'on_track';
    case AtRisk = 'at_risk';
    case Breached = 'breached';
    case Paused = 'paused';
    case Met = 'met';
    case Missed = 'missed';

    /**
     * The CSS modifier used by the mockup (`sla-ok`, `sla-warn`, …).
     */
    public function cssKey(): string
    {
        return match ($this) {
            self::OnTrack => 'ok',
            self::AtRisk => 'warn',
            self::Breached => 'bad',
            self::Paused => 'pause',
            self::Met => 'done',
            self::Missed => 'late',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::OnTrack => 'clock',
            self::AtRisk, self::Missed => 'alert',
            self::Breached => 'flame',
            self::Paused => 'pause',
            self::Met => 'checkc',
        };
    }
}
