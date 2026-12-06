<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users', [
            'users' => User::query()->with('teams')->withCount(['assignedTickets as active_tickets_count' => fn ($q) => $q->whereNull('resolved_at')])->orderBy('name')->get(),
            'teams' => Team::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $password = Str::password(12, symbols: false);

        DB::transaction(function () use ($validated, $password): void {
            $user = new User;
            $user->forceFill([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'role' => $validated['role'],
                'password' => $password,
                'must_change_password' => true,
                'is_active' => true,
            ])->save();
            $user->teams()->sync($this->teamSync($validated));
        });

        return redirect()->route('admin.users.index')
            ->with('status', "Pengguna {$validated['username']} dibuat")
            ->with('temporary_password', ['user' => $validated['username'], 'password' => $password]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if ($request->boolean('reset_password')) {
            $password = Str::password(12, symbols: false);
            $user->forceFill(['password' => $password, 'must_change_password' => true])->save();

            return redirect()->route('admin.users.index')
                ->with('status', "Password {$user->username} direset")
                ->with('temporary_password', ['user' => $user->username, 'password' => $password]);
        }

        $validated = $this->validated($request, $user);

        if ($user->is($request->user()) && ($validated['role'] !== Role::Admin || ! $request->boolean('is_active', true))) {
            return back()->withErrors(['role' => 'Anda tidak bisa menurunkan peran atau menonaktifkan akun sendiri.']);
        }

        DB::transaction(function () use ($user, $validated, $request): void {
            $user->forceFill([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'role' => $validated['role'],
                'is_active' => $request->boolean('is_active', true),
            ])->save();
            $user->teams()->sync($this->teamSync($validated));
        });

        return redirect()->route('admin.users.index')->with('status', "Pengguna {$user->username} disimpan");
    }

    /**
     * @return array{name: string, username: string, email: string, role: Role, teams: list<int>, lead_teams: list<int>}
     */
    private function validated(Request $request, ?User $user = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9._-]+$/i', Rule::unique('users', 'username')->ignore($user)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['required', Rule::enum(Role::class)],
            'teams' => ['nullable', 'array'],
            'teams.*' => ['integer', 'exists:teams,id'],
            'lead_teams' => ['nullable', 'array'],
            'lead_teams.*' => ['integer', 'exists:teams,id'],
        ]);

        return [
            'name' => trim($validated['name']),
            'username' => Str::lower($validated['username']),
            'email' => Str::lower($validated['email']),
            'role' => Role::from($validated['role']),
            'teams' => array_map('intval', $validated['teams'] ?? []),
            'lead_teams' => array_map('intval', $validated['lead_teams'] ?? []),
        ];
    }

    /**
     * @param  array{teams: list<int>, lead_teams: list<int>}  $validated
     * @return array<int, array{is_lead: bool}>
     */
    private function teamSync(array $validated): array
    {
        return collect($validated['teams'])->mapWithKeys(fn (int $id): array => [
            $id => ['is_lead' => in_array($id, $validated['lead_teams'], true)],
        ])->all();
    }
}
