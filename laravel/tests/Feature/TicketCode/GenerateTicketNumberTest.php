<?php

use App\Actions\GenerateTicketNumber;
use App\Actions\UpdateTicketCodeFormat;
use App\Enums\TicketType;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketCodeSetting;
use App\Models\User;
use App\Support\TicketCode\TicketCodeFormat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->generate = app(GenerateTicketNumber::class);
    $this->team = Team::factory()->withDefaultStatuses()->create(['code' => 'NET']);
    $this->admin = User::factory()->admin()->create();
});

function saveFormat(string $pattern, int $digits = 6, array $prefixes = []): void
{
    app(UpdateTicketCodeFormat::class)->handle(
        new TicketCodeFormat($pattern, $digits, array_merge(TicketCodeFormat::defaultPrefixes(), $prefixes)),
        test()->admin,
    );
}

it('creates the default format the first time it is needed', function () {
    $setting = TicketCodeSetting::current();

    expect($setting->pattern)->toBe('{JENIS}-{NO}')
        ->and($setting->digits)->toBe(6)
        ->and(TicketCodeSetting::current()->is($setting))->toBeTrue()
        ->and(TicketCodeSetting::query()->count())->toBe(1);
});

it('numbers each ticket type separately with the default format', function () {
    $now = Carbon::parse('2026-12-06 10:00');

    expect($this->generate->handle(TicketType::Incident, $this->team, $now))->toBe('INC-000001')
        ->and($this->generate->handle(TicketType::Incident, $this->team, $now))->toBe('INC-000002')
        ->and($this->generate->handle(TicketType::ServiceRequest, $this->team, $now))->toBe('SR-000001');
});

it('restarts numbering every year when the pattern has the year', function () {
    saveFormat('{JENIS}-{YYYY}-{NO}', 4);

    expect($this->generate->handle(TicketType::Incident, $this->team, Carbon::parse('2026-12-31')))->toBe('INC-2026-0001')
        ->and($this->generate->handle(TicketType::Incident, $this->team, Carbon::parse('2026-12-31')))->toBe('INC-2026-0002')
        ->and($this->generate->handle(TicketType::Incident, $this->team, Carbon::parse('2027-01-01')))->toBe('INC-2027-0001');
});

it('numbers each team separately when the pattern has the team', function () {
    saveFormat('{TIM}-{NO}', 3);
    $helpdesk = Team::factory()->withDefaultStatuses()->create(['code' => 'HD']);
    $now = now();

    expect($this->generate->handle(TicketType::Incident, $this->team, $now))->toBe('NET-001')
        ->and($this->generate->handle(TicketType::Change, $this->team, $now))->toBe('NET-002')
        ->and($this->generate->handle(TicketType::Incident, $helpdesk, $now))->toBe('HD-001');
});

it('skips numbers that are already taken', function () {
    Ticket::factory()->forTeam($this->team)->create(['number' => 'INC-000001', 'type' => TicketType::Incident]);

    expect($this->generate->handle(TicketType::Incident, $this->team, now()))->toBe('INC-000002');
});

it('keeps existing ticket numbers when the format changes', function () {
    $ticket = Ticket::factory()->forTeam($this->team)->create([
        'number' => $this->generate->handle(TicketType::Incident, $this->team, now()),
        'type' => TicketType::Incident,
    ]);

    saveFormat('{JENIS}-{YY}-{NO}', 3, ['INC' => 'INS']);

    expect($ticket->fresh()->number)->toBe('INC-000001')
        ->and($this->generate->handle(TicketType::Incident, $this->team, Carbon::parse('2026-05-01')))->toBe('INS-26-001');
});

it('continues the old sequence when switching back to an earlier format', function () {
    $this->generate->handle(TicketType::Incident, $this->team, now());
    saveFormat('{JENIS}-{YYYY}-{NO}', 4);
    saveFormat('{JENIS}-{NO}', 6);

    expect($this->generate->handle(TicketType::Incident, $this->team, now()))->toBe('INC-000002');
});

it('previews the next number without taking it', function () {
    $format = TicketCodeSetting::current()->format();

    expect($this->generate->preview(TicketType::Problem, 'NET', now(), $format))->toBe('PRB-000001')
        ->and($this->generate->preview(TicketType::Problem, 'NET', now(), $format))->toBe('PRB-000001')
        ->and($this->generate->handle(TicketType::Problem, $this->team, now()))->toBe('PRB-000001');
});

it('refuses to save an invalid format', function () {
    saveFormat('{JENIS}/{NO}');
})->throws(ValidationException::class);

it('records who changed the format', function () {
    saveFormat('{JENIS}.{NO}');

    expect(TicketCodeSetting::current()->updated_by_id)->toBe($this->admin->id);
});
