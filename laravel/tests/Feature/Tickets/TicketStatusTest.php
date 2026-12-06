<?php

use App\Enums\StatusCategory;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->team = Team::factory()->withDefaultStatuses()->create(['code' => 'NET']);
    $this->engineer = User::factory()->engineer($this->team)->create();
    $this->lead = User::factory()->lead($this->team)->create();
    $this->ticket = Ticket::factory()->forTeam($this->team)->create();
});

function statusOf(Team $team, StatusCategory $category): int
{
    return $team->firstStatusIn($category)->id;
}

test('moving to an in-progress status needs no reason and takes the ticket', function () {
    $this->actingAs($this->engineer)
        ->patchJson(route('tickets.status.update', $this->ticket), ['status_id' => statusOf($this->team, StatusCategory::Active)])
        ->assertOk()
        ->assertJson(['ok' => true]);

    $this->ticket->refresh();
    expect($this->ticket->status->category)->toBe(StatusCategory::Active)
        ->and($this->ticket->assignee_id)->toBe($this->engineer->id);
});

test('a board column can be addressed by category', function () {
    $this->actingAs($this->engineer)
        ->patchJson(route('tickets.status.update', $this->ticket), ['category' => 'active'])
        ->assertOk();

    expect($this->ticket->fresh()->status->category)->toBe(StatusCategory::Active);
});

test('pausing needs a reason and stops the SLA clock', function () {
    $paused = statusOf($this->team, StatusCategory::Paused);

    $this->actingAs($this->engineer)
        ->patchJson(route('tickets.status.update', $this->ticket), ['status_id' => $paused])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['reason' => 'Isi alasan menunggu.']);

    $this->actingAs($this->engineer)
        ->patchJson(route('tickets.status.update', $this->ticket), ['status_id' => $paused, 'reason' => 'Menunggu vendor'])
        ->assertOk();

    $this->ticket->refresh();
    expect($this->ticket->sla_paused_at)->not->toBeNull()
        ->and($this->ticket->events()->latest('id')->first()->body)->toBe('Menunggu vendor');
});

test('resuming adds the paused time to the SLA', function () {
    $this->actingAs($this->engineer)->patchJson(route('tickets.status.update', $this->ticket), [
        'status_id' => statusOf($this->team, StatusCategory::Paused), 'reason' => 'Menunggu vendor',
    ]);

    $this->travel(2)->hours();

    $this->actingAs($this->engineer)->patchJson(route('tickets.status.update', $this->ticket), [
        'status_id' => statusOf($this->team, StatusCategory::Active),
    ])->assertOk();

    $this->ticket->refresh();
    expect($this->ticket->sla_paused_at)->toBeNull()
        ->and($this->ticket->sla_paused_seconds)->toBeGreaterThanOrEqual(7200);
});

test('finishing needs a resolution note and can complete the remaining steps', function () {
    $ticket = Ticket::factory()->forTeam($this->team)->withSteps(3, 1)->create();
    $done = statusOf($this->team, StatusCategory::Done);

    $this->actingAs($this->engineer)
        ->patchJson(route('tickets.status.update', $ticket), ['status_id' => $done])
        ->assertJsonValidationErrors(['reason' => 'Isi catatan penyelesaian.']);

    $this->actingAs($this->engineer)->patchJson(route('tickets.status.update', $ticket), [
        'status_id' => $done, 'reason' => 'Ganti modul SFP', 'complete_remaining_steps' => true,
    ])->assertOk();

    $ticket->refresh();
    expect($ticket->resolved_at)->not->toBeNull()
        ->and($ticket->resolution_note)->toBe('Ganti modul SFP')
        ->and($ticket->steps()->whereNull('done_at')->count())->toBe(0);
});

test('only leads and admins can reopen a finished ticket', function () {
    $ticket = Ticket::factory()->forTeam($this->team)->resolved()->create();
    $open = statusOf($this->team, StatusCategory::Open);

    $this->actingAs($this->engineer)
        ->patchJson(route('tickets.status.update', $ticket), ['status_id' => $open, 'reason' => 'Muncul lagi'])
        ->assertForbidden();

    $this->actingAs($this->lead)
        ->patchJson(route('tickets.status.update', $ticket), ['status_id' => $open])
        ->assertJsonValidationErrors('reason');

    $this->actingAs($this->lead)
        ->patchJson(route('tickets.status.update', $ticket), ['status_id' => $open, 'reason' => 'Muncul lagi'])
        ->assertOk();

    $ticket->refresh();
    expect($ticket->resolved_at)->toBeNull()
        ->and($ticket->status->category)->toBe(StatusCategory::Open);
});

test('a status from another team is rejected', function () {
    $other = Team::factory()->withDefaultStatuses()->create();

    $this->actingAs($this->engineer)
        ->patchJson(route('tickets.status.update', $this->ticket), ['status_id' => $other->defaultStatus()->id])
        ->assertJsonValidationErrors('status_id');
});

test('engineers outside the team cannot change the status', function () {
    $outsider = User::factory()->engineer(Team::factory()->withDefaultStatuses()->create())->create();

    $this->actingAs($outsider)
        ->patchJson(route('tickets.status.update', $this->ticket), ['status_id' => statusOf($this->team, StatusCategory::Active)])
        ->assertForbidden();
});
