<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('users who must change their password are sent to the password page', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('password.edit'));
    $this->actingAs($user)->get(route('password.edit'))->assertOk();
});

test('users can change their password', function () {
    $user = User::factory()->mustChangePassword()->create(['password' => 'temporary123']);

    $this->actingAs($user)->put(route('password.update'), [
        'current_password' => 'temporary123',
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])->assertRedirect(route('dashboard'));

    $user->refresh();
    expect(Hash::check('newpassword123', $user->password))->toBeTrue()
        ->and($user->must_change_password)->toBeFalse();
});

test('the new password must be strong, confirmed and different', function (array $input, string $field) {
    $user = User::factory()->create(['password' => 'current12345']);

    $this->actingAs($user)->put(route('password.update'), [
        'current_password' => 'current12345',
        ...$input,
    ])->assertSessionHasErrors($field);
})->with([
    'too short' => [['password' => 'abc123', 'password_confirmation' => 'abc123'], 'password'],
    'no numbers' => [['password' => 'onlyletters', 'password_confirmation' => 'onlyletters'], 'password'],
    'not confirmed' => [['password' => 'newpassword123', 'password_confirmation' => 'other'], 'password'],
    'same as before' => [['password' => 'current12345', 'password_confirmation' => 'current12345'], 'password'],
    'wrong current password' => [['current_password' => 'nope', 'password' => 'newpassword123', 'password_confirmation' => 'newpassword123'], 'current_password'],
]);
