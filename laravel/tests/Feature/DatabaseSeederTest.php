<?php

use App\Enums\Role;
use App\Models\SlaPolicy;
use App\Models\StepTemplate;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketCodeSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds the production data and the default admin', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('username', 'admin')->firstOrFail();

    expect($admin->role)->toBe(Role::Admin)
        ->and($admin->must_change_password)->toBeTrue()
        ->and(SlaPolicy::query()->count())->toBe(4)
        ->and(StepTemplate::query()->count())->toBe(17)
        ->and(TicketCodeSetting::query()->count())->toBe(1)
        ->and(Team::query()->count())->toBe(0);
});

it('can run the production seeders twice', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('username', 'admin')->count())->toBe(1)
        ->and(StepTemplate::query()->count())->toBe(17);
});

it('seeds the demo teams, users and numbered tickets', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(Team::query()->count())->toBe(6)
        ->and(User::query()->where('username', 'rizky')->exists())->toBeTrue()
        ->and(Ticket::query()->count())->toBe(40)
        ->and(Ticket::query()->where('number', 'INC-000001')->exists())->toBeTrue()
        ->and(Ticket::query()->pluck('number')->unique())->toHaveCount(40);

    Ticket::query()->with('status')->each(function (Ticket $ticket) {
        expect($ticket->status->team_id)->toBe($ticket->team_id);
    });
});
