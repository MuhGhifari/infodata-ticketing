<?php

use App\Enums\TicketEventKind;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\SlaPolicySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(SlaPolicySeeder::class);
    $this->team = Team::factory()->withDefaultStatuses()->create(['code' => 'NET']);
    $this->engineer = User::factory()->engineer($this->team)->create();
    $this->ticket = Ticket::factory()->forTeam($this->team)->withSteps(2)->create(['priority' => 'P3']);
    $this->outsider = User::factory()->engineer(Team::factory()->withDefaultStatuses()->create())->create();
});

test('team members can add notes', function () {
    $this->actingAs($this->engineer)
        ->postJson(route('tickets.notes.store', $this->ticket), ['body' => 'Sudah cek kabel'])
        ->assertOk();

    expect($this->ticket->events()->where('kind', TicketEventKind::Note)->value('body'))->toBe('Sudah cek kabel');
});

test('team members can add, tick, rename and remove steps', function () {
    $this->actingAs($this->engineer);

    $this->postJson(route('tickets.steps.store', $this->ticket), ['text' => 'Cek log'])->assertOk();
    $step = $this->ticket->steps()->where('text', 'Cek log')->sole();

    $this->patchJson(route('tickets.steps.update', [$this->ticket, $step]), ['done' => true])->assertOk();
    expect($step->fresh()->done_at)->not->toBeNull();

    $this->patchJson(route('tickets.steps.update', [$this->ticket, $step]), ['text' => 'Cek log switch'])->assertOk();
    expect($step->fresh()->text)->toBe('Cek log switch');

    $this->deleteJson(route('tickets.steps.destroy', [$this->ticket, $step]))->assertOk();
    expect($this->ticket->steps()->count())->toBe(2);
});

test('a step of another ticket cannot be reached through this ticket', function () {
    $other = Ticket::factory()->forTeam($this->team)->withSteps(1)->create();

    $this->actingAs($this->engineer)
        ->patchJson(route('tickets.steps.update', [$this->ticket, $other->steps()->first()]), ['done' => true])
        ->assertNotFound();
});

test('changing the priority recalculates the SLA deadline', function () {
    $before = $this->ticket->sla_due_at;

    $this->actingAs($this->engineer)
        ->patchJson(route('tickets.update', $this->ticket), ['priority' => 'P1'])
        ->assertOk();

    $this->ticket->refresh();
    expect($this->ticket->priority->value)->toBe('P1')
        ->and($this->ticket->sla_due_at->equalTo($before))->toBeFalse();
});

test('engineers outside the team cannot edit the ticket', function () {
    $this->actingAs($this->outsider);

    $this->patchJson(route('tickets.update', $this->ticket), ['priority' => 'P1'])->assertForbidden();
    $this->postJson(route('tickets.notes.store', $this->ticket), ['body' => 'x'])->assertForbidden();
    $this->postJson(route('tickets.steps.store', $this->ticket), ['text' => 'x'])->assertForbidden();
});

test('engineers cannot assign a ticket to someone else, leads can', function () {
    $colleague = User::factory()->engineer($this->team)->create();
    $lead = User::factory()->lead($this->team)->create();

    $this->actingAs($this->engineer)
        ->patchJson(route('tickets.update', $this->ticket), ['assignee_id' => $colleague->id])
        ->assertForbidden();

    $this->actingAs($this->engineer)
        ->patchJson(route('tickets.update', $this->ticket), ['assignee_id' => $this->engineer->id])
        ->assertOk();

    $this->actingAs($lead)
        ->patchJson(route('tickets.update', $this->ticket), ['assignee_id' => $colleague->id])
        ->assertOk();

    expect($this->ticket->fresh()->assignee_id)->toBe($colleague->id);
});

test('moving a ticket to another team keeps its number and uses that team\'s statuses', function () {
    $admin = User::factory()->admin()->create();
    $target = Team::factory()->withDefaultStatuses()->create(['code' => 'APP']);
    $number = $this->ticket->number;

    $this->actingAs($admin)
        ->patchJson(route('tickets.update', $this->ticket), ['team' => 'APP'])
        ->assertOk();

    $this->ticket->refresh();
    expect($this->ticket->team_id)->toBe($target->id)
        ->and($this->ticket->status->team_id)->toBe($target->id)
        ->and($this->ticket->number)->toBe($number);
});
