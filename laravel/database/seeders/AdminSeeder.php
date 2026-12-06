<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /**
     * The default Admin. Safe to run twice: an existing password is never overwritten.
     */
    public function run(): void
    {
        $username = (string) env('ADMIN_USERNAME', 'admin');

        if (User::query()->where('username', $username)->exists()) {
            return;
        }

        $password = (string) env('ADMIN_PASSWORD', '');
        $generated = $password === '';

        if ($generated) {
            $password = Str::password(16, symbols: false);
        }

        User::query()->create([
            'name' => 'Muamar Azzriel Fattah',
            'username' => $username,
            'email' => (string) env('ADMIN_EMAIL', 'admin@example.com'),
            'password' => $password,
            'role' => Role::Admin,
            'is_active' => true,
            'must_change_password' => true,
        ]);

        if ($generated) {
            $this->command?->warn("Default Admin created. Username: {$username} · Password: {$password} (shown once; change it at first login)");
        }
    }
}
