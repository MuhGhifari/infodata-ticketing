<?php

namespace App\Support\Sla;

use App\Enums\Priority;
use App\Enums\SlaState;
use App\Enums\SlaUnit;
use App\Enums\StatusCategory;
use App\Models\Ticket;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Pure SLA rules: no database calls. Policies and holidays are passed in.
 */
final class SlaCalculator
{
    /**
     * @param  array<string, array{amount: int, unit: SlaUnit}>  $policies  Priority value => policy
     */
    public function __construct(
        private readonly BusinessCalendar $calendar,
        private readonly array $policies,
        private readonly float $atRiskRatio = 0.75,
    ) {}

    public function dueAt(Priority $priority, CarbonInterface $createdAt): CarbonImmutable
    {
        $createdAt = CarbonImmutable::instance($createdAt);
        $policy = $this->policies[$priority->value] ?? ['amount' => 8, 'unit' => SlaUnit::Hours];

        if ($policy['unit'] === SlaUnit::Hours) {
            return $createdAt->addHours($policy['amount']);
        }

        $minutes = (int) round($policy['amount'] * $this->calendar->hoursPerDay() * 60);

        return $this->calendar->addWorkingMinutes($createdAt, $minutes)->setTimezone($createdAt->getTimezone());
    }

    /**
     * "4 jam" or "3 hari kerja".
     */
    public function targetLabel(Priority $priority): string
    {
        $policy = $this->policies[$priority->value] ?? ['amount' => 8, 'unit' => SlaUnit::Hours];

        return $policy['unit'] === SlaUnit::Hours ? "{$policy['amount']} jam" : "{$policy['amount']} hari kerja";
    }

    public function snapshot(Ticket $ticket, ?CarbonInterface $now = null): SlaSnapshot
    {
        $now = CarbonImmutable::instance($now ?? now());
        $created = CarbonImmutable::instance($ticket->created_at ?? $now);
        $baseDue = CarbonImmutable::instance($ticket->sla_due_at);
        $pausedSeconds = (int) $ticket->sla_paused_seconds;
        $total = max(1, $baseDue->getTimestamp() - $created->getTimestamp());
        $due = $baseDue->addSeconds($pausedSeconds);
        $category = $ticket->status?->category;

        if ($category === StatusCategory::Done) {
            $resolved = CarbonImmutable::instance($ticket->resolved_at ?? $now);
            $met = $resolved->lessThanOrEqualTo($due);

            return new SlaSnapshot(
                $met ? SlaState::Met : SlaState::Missed,
                $met ? 'SLA tercapai' : 'Selesai terlambat '.self::duration($resolved->getTimestamp() - $due->getTimestamp()),
                $met ? 'Tercapai' : 'Terlambat',
                $due,
                1.0,
            );
        }

        if ($category === StatusCategory::Paused && $ticket->sla_paused_at !== null) {
            $pausedAt = CarbonImmutable::instance($ticket->sla_paused_at);
            $remaining = $due->getTimestamp() - $pausedAt->getTimestamp();
            $used = ($pausedAt->getTimestamp() - $created->getTimestamp() - $pausedSeconds) / $total;

            return new SlaSnapshot(
                SlaState::Paused,
                $remaining >= 0 ? 'Dijeda · sisa '.self::duration($remaining) : 'Dijeda · lewat '.self::duration($remaining),
                'Dijeda',
                $due->addSeconds($now->getTimestamp() - $pausedAt->getTimestamp()),
                min(1.0, max(0.0, $used)),
                $remaining < 0,
            );
        }

        if ($now->greaterThan($due)) {
            $late = self::duration($now->getTimestamp() - $due->getTimestamp());

            return new SlaSnapshot(SlaState::Breached, 'Lewat SLA '.$late, 'Lewat '.$late, $due, 1.0, true);
        }

        $used = ($now->getTimestamp() - $created->getTimestamp() - $pausedSeconds) / $total;
        $left = 'Sisa '.self::duration($due->getTimestamp() - $now->getTimestamp());

        return new SlaSnapshot(
            $used >= $this->atRiskRatio ? SlaState::AtRisk : SlaState::OnTrack,
            $left,
            $left,
            $due,
            max(0.0, $used),
        );
    }

    /**
     * "45m", "2j 5m" or "3 hari 4j", like the mockup.
     */
    public static function duration(int $seconds): string
    {
        $minutes = (int) round(abs($seconds) / 60);

        if ($minutes < 60) {
            return $minutes.'m';
        }

        $hours = intdiv($minutes, 60);

        if ($hours < 24) {
            return $hours.'j '.($minutes % 60).'m';
        }

        return intdiv($hours, 24).' hari '.($hours % 24).'j';
    }
}
