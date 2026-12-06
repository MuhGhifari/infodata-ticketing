<?php

use App\Enums\TicketEventKind;
use App\Models\StepTemplate;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->team = Team::factory()->withDefaultStatuses()->create(['code' => 'NET']);
    $this->other = Team::factory()->withDefaultStatuses()->create(['code' => 'APP']);
    $this->user = User::factory()->engineer($this->team)->create();
    $this->actingAs($this->user);
});

function ticketInput(array $overrides = []): array
{
    return [
        'title' => 'VPN kantor cabang putus',
        'type' => 'INC',
        'team' => 'NET',
        'priority' => 'P2',
        'description' => 'Sejak pagi tidak bisa tersambung.',
        ...$overrides,
    ];
}

test('a ticket is created with a number, SLA deadline, steps from the template and a history entry', function () {
    StepTemplate::query()->create(['ticket_type' => 'INC', 'position' => 0, 'text' => 'Identifikasi dampak']);
    StepTemplate::query()->create(['ticket_type' => 'INC', 'position' => 1, 'text' => 'Pulihkan layanan']);

    $this->post(route('tickets.store'), ticketInput(['assignee_id' => $this->user->id]))
        ->assertRedirect();

    $ticket = Ticket::query()->sole();

    expect($ticket->number)->toBe('INC-000001')
        ->and($ticket->team->is($this->team))->toBeTrue()
        ->and($ticket->status->is($this->team->defaultStatus()))->toBeTrue()
        ->and($ticket->reporter_id)->toBe($this->user->id)
        ->and($ticket->assignee_id)->toBe($this->user->id)
        ->and($ticket->sla_due_at)->not->toBeNull()
        ->and($ticket->steps()->pluck('text')->all())->toBe(['Identifikasi dampak', 'Pulihkan layanan'])
        ->and($ticket->events()->pluck('kind')->all())->toContain(TicketEventKind::Created, TicketEventKind::Assigned);
});

test('the next ticket of the same type gets the next number', function () {
    $this->post(route('tickets.store'), ticketInput());
    $this->post(route('tickets.store'), ticketInput());

    expect(Ticket::query()->orderBy('id')->pluck('number')->all())->toBe(['INC-000001', 'INC-000002']);
});

test('required fields are validated', function (string $field) {
    $this->post(route('tickets.store'), ticketInput([$field => '']))->assertSessionHasErrors($field);
    expect(Ticket::query()->count())->toBe(0);
})->with(['title', 'type', 'team', 'priority', 'description']);

test('the assignee must belong to the chosen team', function () {
    $outsider = User::factory()->engineer($this->other)->create();

    $this->post(route('tickets.store'), ticketInput(['assignee_id' => $outsider->id]))
        ->assertSessionHasErrors('assignee_id');
});

test('inactive teams cannot receive new tickets', function () {
    $this->team->update(['is_active' => false]);

    $this->post(route('tickets.store'), ticketInput())->assertSessionHasErrors('team');
});
