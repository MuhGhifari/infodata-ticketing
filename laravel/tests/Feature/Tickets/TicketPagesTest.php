<?php

use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->team = Team::factory()->withDefaultStatuses()->create(['code' => 'NET', 'name' => 'Network']);
    $this->user = User::factory()->engineer($this->team)->create();
    $this->ticket = Ticket::factory()->forTeam($this->team)->withSteps(3, 1)->create([
        'number' => 'INC-000001',
        'title' => 'Switch core restart',
        'priority' => 'P1',
        'assignee_id' => $this->user->id,
    ]);
    $this->actingAs($this->user);
});

test('every main page renders', function (string $route, array $parameters = []) {
    $this->get(route($route, $parameters))->assertOk();
})->with([
    'dashboard' => ['dashboard'],
    'board, all teams' => ['board'],
    'board, one team' => ['board', ['team' => 'NET']],
    'board, my tickets' => ['board', ['mine' => 1]],
    'list' => ['tickets.index'],
    'create' => ['tickets.create'],
    'password' => ['password.edit'],
]);

test('the board shows the team\'s status columns and its tickets', function () {
    $this->get(route('board', $this->team))
        ->assertOk()
        ->assertSee('Switch core restart')
        ->assertSee($this->team->statuses->first()->label);
});

test('the list filters and searches tickets', function () {
    Ticket::factory()->forTeam($this->team)->create(['title' => 'Printer offline', 'priority' => 'P4']);

    $this->get(route('tickets.index', ['q' => 'switch']))
        ->assertSee('Switch core restart')
        ->assertDontSee('Printer offline');

    $this->get(route('tickets.index', ['priority' => 'P4']))
        ->assertSee('Printer offline')
        ->assertDontSee('Switch core restart');
});

test('the list can be filtered by breached SLA', function () {
    Ticket::factory()->forTeam($this->team)->breached()->create(['title' => 'Late ticket']);

    $this->get(route('tickets.index', ['sla' => 'breached']))
        ->assertSee('Late ticket')
        ->assertDontSee('Switch core restart');
});

test('the ticket page renders in full and as a drawer fragment', function () {
    $this->get(route('tickets.show', $this->ticket))
        ->assertOk()
        ->assertSee('<html', false)
        ->assertSee('Switch core restart');

    $this->get(route('tickets.show', $this->ticket), ['X-Drawer' => '1'])
        ->assertOk()
        ->assertDontSee('<html', false)
        ->assertSee('data-ticket-detail="INC-000001"', false);
});

test('the create form renders as a modal fragment', function () {
    $this->get(route('tickets.create'), ['X-Modal' => '1'])
        ->assertOk()
        ->assertDontSee('<html', false)
        ->assertSee('data-create-form', false);
});

test('an unknown ticket number is a 404', function () {
    $this->get('/tickets/INC-999999')->assertNotFound();
});

test('tickets can be exported as CSV', function () {
    $response = $this->get(route('tickets.export'));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv')
        ->and($response->streamedContent())->toContain('INC-000001')->toContain('Switch core restart');
});

test('non-admins cannot open the admin pages', function () {
    $this->get(route('admin.sla.edit'))->assertForbidden();
});
