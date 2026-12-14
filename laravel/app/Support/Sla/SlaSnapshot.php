<?php

namespace App\Support\Sla;

use App\Enums\SlaState;
use Carbon\CarbonImmutable;

/**
 * The SLA situation of one ticket at one moment, ready for display.
 */
final readonly class SlaSnapshot
{
    public function __construct(
        public SlaState $state,
        public string $label,
        public string $shortLabel,
        public CarbonImmutable $dueAt,
        public float $percentUsed,
        public bool $breached = false,
    ) {}

    public function isBreached(): bool
    {
        return $this->breached;
    }

    public function isAtRisk(): bool
    {
        return $this->state === SlaState::AtRisk;
    }

    public function isOnTrack(): bool
    {
        return $this->state === SlaState::OnTrack || ($this->state === SlaState::Paused && ! $this->breached);
    }
}
