<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusCategory;
use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(): View
    {
        return view('admin.teams', [
            'teams' => Team::query()->with('members')->withCount(['tickets as active_tickets_count' => fn ($q) => $q->whereNull('resolved_at')])->orderBy('name')->get(),
            'users' => User::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);

        DB::transaction(function () use ($validated): void {
            $team = Team::query()->create($validated);
            $flow = [['Terbuka', StatusCategory::Open], ['Dikerjakan', StatusCategory::Active], ['Menunggu', StatusCategory::Paused], ['Selesai', StatusCategory::Done]];

            foreach ($flow as $position => [$label, $category]) {
                $team->statuses()->create(['label' => $label, 'category' => $category, 'color' => $category->defaultColor(), 'position' => $position]);
            }
        });

        return redirect()->route('admin.teams.index')->with('status', "Tim {$validated['name']} dibuat");
    }

    public function update(Request $request, Team $team): RedirectResponse
    {
        $validated = $this->validated($request, $team);
        $members = $request->validate([
            'members' => ['nullable', 'array'],
            'members.*' => ['integer', 'exists:users,id'],
            'leads' => ['nullable', 'array'],
            'leads.*' => ['integer', 'exists:users,id'],
        ]);

        DB::transaction(function () use ($team, $validated, $members): void {
            $team->update($validated);
            $leads = array_map('intval', $members['leads'] ?? []);
            $team->members()->sync(collect($members['members'] ?? [])->mapWithKeys(fn ($id): array => [
                (int) $id => ['is_lead' => in_array((int) $id, $leads, true)],
            ])->all());
        });

        return redirect()->route('admin.teams.index')->with('status', "Tim {$team->name} disimpan");
    }

    /**
     * @return array{name: string, code: string, color: string, is_active: bool}
     */
    private function validated(Request $request, ?Team $team = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('teams', 'name')->ignore($team)],
            'code' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9]+$/', Rule::unique('teams', 'code')->ignore($team)],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'is_active' => ['sometimes', 'boolean'],
        ], ['code.regex' => 'Kode tim hanya boleh huruf dan angka (dipakai di URL dan kode tiket).']);

        return [
            'name' => trim($validated['name']),
            'code' => strtoupper($validated['code']),
            'color' => $validated['color'],
            'is_active' => $request->boolean('is_active', true),
        ];
    }
}
