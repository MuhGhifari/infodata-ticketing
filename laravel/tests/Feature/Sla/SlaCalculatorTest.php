<?php

use App\Enums\Priority;
use App\Enums\SlaState;
use App\Enums\SlaUnit;
use App\Enums\StatusCategory;
use App\Models\Status;
use App\Models\Ticket;
use App\Support\Sla\BusinessCalendar;
use App\Support\Sla\SlaCalculator;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->calendar = new BusinessCalendar(holidays: ['2026-12-25']);
    $this->calc = new SlaCalculator($this->calendar, [
        'P1' => ['amount' => 4, 'unit' => SlaUnit::Hours],
        'P3' => ['amount' => 3, 'unit' => SlaUnit::BusinessDays],
    ]);
});

function jkt(string $time): CarbonImmutable
{
    return CarbonImmutable::parse($time, 'Asia/Jakarta');
}

function slaTicket(string $created, string $due, StatusCategory $category, array $attributes = []): Ticket
{
    $ticket = new Ticket([
        'sla_due_at' => jkt($due),
        'sla_paused_seconds' => 0,
        ...$attributes,
    ]);
    $ticket->created_at = jkt($created);
    $ticket->setRelation('status', new Status(['category' => $category]));

    return $ticket;
}

test('hour targets are counted on the clock', function () {
    expect($this->calc->dueAt(Priority::Critical, jkt('2026-12-04 16:00'))->equalTo(jkt('2026-12-04 20:00')))->toBeTrue()
        ->and($this->calc->targetLabel(Priority::Critical))->toBe('4 jam');
});

test('working-day targets skip nights, weekends and holidays', function () {
    // Wed 23 Dec 10:00 + 3 working days (27h): Thu 24, (Fri 25 is a holiday), Mon 28, Tue 29 10:00.
    expect($this->calc->dueAt(Priority::Medium, jkt('2026-12-23 10:00'))->format('Y-m-d H:i'))->toBe('2026-12-29 10:00')
        ->and($this->calc->targetLabel(Priority::Medium))->toBe('3 hari kerja');
});

test('a ticket created after hours starts counting the next working morning', function () {
    // Fri 18:00 -> Mon 08:00 + 27h of working time = Wed 17:00.
    expect($this->calc->dueAt(Priority::Medium, jkt('2026-12-04 18:00'))->format('Y-m-d H:i'))->toBe('2026-12-09 17:00');
});

test('unknown priorities fall back to eight hours', function () {
    expect($this->calc->dueAt(Priority::High, jkt('2026-12-04 08:00'))->format('H:i'))->toBe('16:00');
});

test('snapshot states follow the time used', function (string $now, SlaState $state, bool $breached) {
    $ticket = slaTicket('2026-12-04 08:00', '2026-12-04 12:00', StatusCategory::Active);

    $snapshot = $this->calc->snapshot($ticket, jkt($now));

    expect($snapshot->state)->toBe($state)
        ->and($snapshot->breached)->toBe($breached);
})->with([
    'just started' => ['2026-12-04 09:00', SlaState::OnTrack, false],
    'three quarters used' => ['2026-12-04 11:00', SlaState::AtRisk, false],
    'past the deadline' => ['2026-12-04 13:30', SlaState::Breached, true],
]);

test('a breached snapshot says how late it is', function () {
    $snapshot = $this->calc->snapshot(slaTicket('2026-12-04 08:00', '2026-12-04 12:00', StatusCategory::Open), jkt('2026-12-04 14:05'));

    expect($snapshot->label)->toBe('Lewat SLA 2j 5m');
});

test('paused time pushes the deadline back', function () {
    $ticket = slaTicket('2026-12-04 08:00', '2026-12-04 12:00', StatusCategory::Active, ['sla_paused_seconds' => 3 * 3600]);

    expect($this->calc->snapshot($ticket, jkt('2026-12-04 13:00'))->state)->toBe(SlaState::OnTrack);
});

test('a paused ticket keeps its remaining time frozen', function () {
    $ticket = slaTicket('2026-12-04 08:00', '2026-12-04 12:00', StatusCategory::Paused, ['sla_paused_at' => jkt('2026-12-04 10:00')]);

    $snapshot = $this->calc->snapshot($ticket, jkt('2026-12-04 18:00'));

    expect($snapshot->state)->toBe(SlaState::Paused)
        ->and($snapshot->label)->toBe('Dijeda · sisa 2j 0m')
        ->and($snapshot->breached)->toBeFalse();
});

test('finished tickets are met or missed', function (string $resolved, SlaState $state) {
    $ticket = slaTicket('2026-12-04 08:00', '2026-12-04 12:00', StatusCategory::Done, ['resolved_at' => jkt($resolved)]);

    expect($this->calc->snapshot($ticket, jkt('2026-12-05 08:00'))->state)->toBe($state);
})->with([
    'in time' => ['2026-12-04 11:59', SlaState::Met],
    'late' => ['2026-12-04 12:30', SlaState::Missed],
]);

test('durations are written like the mockup', function (int $seconds, string $text) {
    expect(SlaCalculator::duration($seconds))->toBe($text);
})->with([
    [45 * 60, '45m'],
    [125 * 60, '2j 5m'],
    [(3 * 24 + 4) * 3600, '3 hari 4j'],
]);
