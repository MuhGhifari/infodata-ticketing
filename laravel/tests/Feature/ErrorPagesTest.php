<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the 403 page is in Indonesian', function () {
    $engineer = User::factory()->create(['role' => Role::Engineer]);

    $this->actingAs($engineer)->get(route('admin.sla.edit'))
        ->assertForbidden()
        ->assertSee('Akses ditolak')
        ->assertSee('Anda tidak punya akses ke halaman atau tindakan ini.')
        ->assertDontSee('This action is unauthorized.');
});

test('the 404 page is in Indonesian', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/tickets/TIDAK-ADA')
        ->assertNotFound()
        ->assertSee('Halaman tidak ditemukan');
});

test('JSON requests still get a JSON 403', function () {
    $engineer = User::factory()->create(['role' => Role::Engineer]);

    $this->actingAs($engineer)->getJson(route('admin.sla.edit'))
        ->assertForbidden()
        ->assertJsonStructure(['message']);
});
