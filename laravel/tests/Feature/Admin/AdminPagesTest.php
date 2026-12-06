<?php

use App\Enums\Priority;
use App\Enums\Role;
use App\Enums\StatusCategory;
use App\Models\Holiday;
use App\Models\SlaPolicy;
use App\Models\StepTemplate;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketCodeSetting;
use App\Models\User;
use App\Support\Sla\SlaCalculator;
use Database\Seeders\SlaPolicySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(SlaPolicySeeder::class);
    $this->team = Team::factory()->withDefaultStatuses()->create(['code' => 'NET', 'name' => 'Network']);
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

test('every admin page renders', function (string $route, array $parameters = []) {
    $this->get(route($route, $parameters))->assertOk();
})->with([
    'sla' => ['admin.sla.edit'],
    'statuses' => ['admin.teams.statuses.edit', ['team' => 'NET']],
    'step templates' => ['admin.step-templates.edit'],
    'ticket code' => ['admin.ticket-code.edit'],
    'teams' => ['admin.teams.index'],
    'users' => ['admin.users.index'],
]);

test('the statuses tab opens the first team', function () {
    $this->get(route('admin.statuses'))->assertRedirect(route('admin.teams.statuses.edit', $this->team));
});

test('leads and engineers cannot reach admin', function (string $role) {
    $user = User::factory()->{$role}($this->team)->create();

    $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($user)->put(route('admin.ticket-code.update'), [])->assertForbidden();
})->with(['lead', 'engineer']);

test('SLA policies can be changed', function () {
    $policies = collect(Priority::cases())->mapWithKeys(fn (Priority $p) => [$p->value => ['amount' => 2, 'unit' => 'hours']])->all();

    $this->put(route('admin.sla.update'), ['policies' => $policies])->assertRedirect(route('admin.sla.edit'));

    expect(SlaPolicy::query()->where('priority', 'P4')->value('amount'))->toBe(2);
    app()->forgetScopedInstances();
    expect(app(SlaCalculator::class)->targetLabel(Priority::Low))->toBe('2 jam');
});

test('holidays can be added once and removed', function () {
    $this->post(route('admin.holidays.store'), ['date' => '2026-12-25', 'name' => 'Natal'])->assertRedirect();
    $this->post(route('admin.holidays.store'), ['date' => '2026-12-25', 'name' => 'Natal'])->assertSessionHasErrors('date');

    $holiday = Holiday::query()->sole();
    $this->delete(route('admin.holidays.destroy', $holiday))->assertRedirect();
    expect(Holiday::query()->count())->toBe(0);
});

test('step templates are saved one line per step', function () {
    $this->put(route('admin.step-templates.update'), ['steps' => ['INC' => "Identifikasi\n\n  Pulihkan  \n"]])->assertRedirect();

    expect(StepTemplate::query()->where('ticket_type', 'INC')->orderBy('position')->pluck('text')->all())->toBe(['Identifikasi', 'Pulihkan']);
});

test('the ticket code format can be previewed and saved', function () {
    $input = ['pattern' => '{TIM}-{JENIS}-{YYYY}-{NO}', 'digits' => 4, 'prefixes' => ['INC' => 'inc', 'SR' => 'SR', 'CHG' => 'CHG', 'PRB' => 'PRB'], 'team' => 'NET'];

    $this->postJson(route('admin.ticket-code.preview'), $input)
        ->assertOk()
        ->assertJsonPath('codes.INC', 'NET-INC-'.now()->format('Y').'-0001');

    $this->put(route('admin.ticket-code.update'), $input)->assertRedirect();

    expect(TicketCodeSetting::current()->pattern)->toBe('{TIM}-{JENIS}-{YYYY}-{NO}');
});

test('an invalid ticket code pattern is rejected', function () {
    $this->postJson(route('admin.ticket-code.preview'), ['pattern' => '{TIM}-{YY}', 'digits' => 6, 'prefixes' => ['INC' => 'INC', 'SR' => 'SR', 'CHG' => 'CHG', 'PRB' => 'PRB']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('pattern');
});

test('teams can be created with the default status flow', function () {
    $this->post(route('admin.teams.store'), ['name' => 'Database', 'code' => 'dba', 'color' => '#7C3AED'])->assertRedirect();

    $team = Team::query()->where('code', 'DBA')->sole();
    expect($team->statuses()->count())->toBeGreaterThan(0)
        ->and($team->defaultStatus()->category)->toBe(StatusCategory::Open);
});

test('team members and leads can be set', function () {
    $user = User::factory()->create(['role' => Role::Lead]);

    $this->put(route('admin.teams.update', $this->team), [
        'name' => 'Network', 'code' => 'NET', 'color' => '#2563EB', 'is_active' => 1,
        'members' => [$user->id], 'leads' => [$user->id],
    ])->assertRedirect();

    expect($this->team->members()->whereKey($user->id)->first()->pivot->is_lead)->toBeTruthy();
});

test('a status can be renamed, and a deleted status moves its tickets', function () {
    $statuses = $this->team->statuses()->get();
    $doomed = $statuses->firstWhere('category', StatusCategory::Active);
    $ticket = Ticket::factory()->forTeam($this->team)->create(['status_id' => $doomed->id]);
    $target = $statuses->first();

    $rows = $statuses->map(fn ($s) => [
        'id' => $s->id,
        'label' => $s->is($target) ? 'Baru' : $s->label,
        'color' => $s->color,
        'category' => $s->category->value,
        'delete' => $s->is($doomed) ? 1 : 0,
        'move_to' => $s->is($doomed) ? (string) $target->id : null,
    ])->all();

    $this->put(route('admin.teams.statuses.update', $this->team), ['statuses' => $rows])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect($target->fresh()->label)->toBe('Baru')
        ->and($ticket->fresh()->status_id)->toBe($target->id);
});

test('new users get a temporary password shown once', function () {
    $this->post(route('admin.users.store'), [
        'name' => 'Dina Lestari', 'username' => 'Dina', 'email' => 'dina@example.test', 'role' => 'engineer', 'teams' => [$this->team->id],
    ])->assertRedirect(route('admin.users.index'))->assertSessionHas('temporary_password');

    $user = User::query()->where('username', 'dina')->sole();
    $password = session('temporary_password')['password'];

    expect($user->must_change_password)->toBeTrue()
        ->and(Hash::check($password, $user->password))->toBeTrue()
        ->and($user->teams()->pluck('teams.id')->all())->toBe([$this->team->id]);
});

test('admins cannot demote themselves', function () {
    $this->put(route('admin.users.update', $this->admin), [
        'name' => $this->admin->name, 'username' => $this->admin->username, 'email' => $this->admin->email, 'role' => 'engineer',
    ])->assertSessionHasErrors('role');

    expect($this->admin->fresh()->role)->toBe(Role::Admin);
});

test('a password can be reset', function () {
    $user = User::factory()->create(['password' => 'old-password1']);

    $this->put(route('admin.users.update', $user), ['reset_password' => 1])->assertSessionHas('temporary_password');

    expect($user->fresh()->must_change_password)->toBeTrue()
        ->and(Hash::check('old-password1', $user->fresh()->password))->toBeFalse();
});
