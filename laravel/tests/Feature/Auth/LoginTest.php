<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the login page renders', function () {
    $this->get(route('login'))->assertOk()->assertSee('name="login"', false);
});

test('users can log in with their username or email', function (string $field) {
    $user = User::factory()->create(['username' => 'rizky', 'email' => 'rizky@example.test', 'password' => 'secret12345']);

    $this->post(route('login.store'), ['login' => $user->{$field}, 'password' => 'secret12345'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull();
})->with(['username', 'email']);

test('a wrong password is rejected', function () {
    User::factory()->create(['username' => 'rizky', 'password' => 'secret12345']);

    $this->from(route('login'))->post(route('login.store'), ['login' => 'rizky', 'password' => 'nope'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['login' => 'Username atau password salah.']);

    $this->assertGuest();
});

test('inactive users cannot log in', function () {
    User::factory()->inactive()->create(['username' => 'old', 'password' => 'secret12345']);

    $this->post(route('login.store'), ['login' => 'old', 'password' => 'secret12345'])
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

test('guests are sent to the login page', function (string $path) {
    $this->get($path)->assertRedirect(route('login'));
})->with(['/dashboard', '/board', '/tickets', '/admin/sla']);

test('a user deactivated while logged in is logged out on the next request', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $user->update(['is_active' => false]);

    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('users can log out', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('login is rate limited after five failed attempts, with the message on the form', function () {
    User::factory()->create(['username' => 'rizky', 'password' => 'secret12345']);

    foreach (range(1, 5) as $attempt) {
        $this->from(route('login'))->post(route('login.store'), ['login' => 'rizky', 'password' => 'nope']);
    }

    $this->from(route('login'))->post(route('login.store'), ['login' => 'rizky', 'password' => 'secret12345'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('login')
        ->assertSessionHasInput('login', 'rizky');

    expect(session('errors')->first('login'))->toStartWith('Terlalu banyak percobaan. Coba lagi dalam ');
    $this->assertGuest();
});
