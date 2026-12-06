<?php

namespace App\Http\Controllers\Admin;

use App\Actions\SaveTeamStatuses;
use App\Enums\StatusCategory;
use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TeamStatusController extends Controller
{
    /**
     * Opens the admin's own team, or the first team.
     */
    public function index(Request $request): RedirectResponse
    {
        $team = $request->user()->teams->first() ?? Team::query()->orderBy('name')->firstOrFail();

        return redirect()->route('admin.teams.statuses.edit', $team);
    }

    public function edit(Team $team): View
    {
        $team->load('statuses');

        return view('admin.statuses', [
            'team' => $team,
            'teams' => Team::query()->withCount('statuses')->orderBy('name')->get(),
            'ticketCounts' => Ticket::query()->where('team_id', $team->id)->selectRaw('status_id, count(*) as total')
                ->groupBy('status_id')->pluck('total', 'status_id'),
        ]);
    }

    public function update(Request $request, Team $team, SaveTeamStatuses $saveTeamStatuses): RedirectResponse
    {
        $validated = $request->validate([
            'statuses' => ['required', 'array', 'min:1'],
            'statuses.*.id' => ['nullable', 'integer', Rule::exists('statuses', 'id')->where('team_id', $team->id)],
            'statuses.*.label' => ['required', 'string', 'max:50'],
            'statuses.*.color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'statuses.*.category' => ['required', Rule::enum(StatusCategory::class)],
            'statuses.*.delete' => ['sometimes', 'boolean'],
            'statuses.*.move_to' => ['nullable', 'string'],
        ], [
            'statuses.*.label.required' => 'Nama status tidak boleh kosong.',
        ]);

        $rows = collect($validated['statuses'])->values();
        $moves = $rows->filter(fn (array $row): bool => ! empty($row['delete']) && ! empty($row['id']))
            ->mapWithKeys(fn (array $row): array => [(int) $row['id'] => $row['move_to'] ?? null])->all();

        $statuses = $rows->reject(fn (array $row): bool => ! empty($row['delete']))->values()->map(fn (array $row): array => [
            'id' => isset($row['id']) ? (int) $row['id'] : null,
            'label' => trim($row['label']),
            'color' => $row['color'],
            'category' => StatusCategory::from($row['category']),
        ]);

        if ($statuses->isEmpty()) {
            throw ValidationException::withMessages(['statuses' => 'Minimal harus ada satu status.']);
        }

        $labels = $statuses->map(fn (array $row): string => mb_strtolower($row['label']));
        $error = match (true) {
            $labels->duplicates()->isNotEmpty() => 'Nama status tidak boleh sama.',
            ! $statuses->contains('category', StatusCategory::Open) => 'Harus ada minimal satu status berkategori "Belum dikerjakan" untuk tiket baru.',
            ! $statuses->contains('category', StatusCategory::Done) => 'Harus ada minimal satu status berkategori "Selesai".',
            default => null,
        };

        if ($error !== null) {
            throw ValidationException::withMessages(['statuses' => $error]);
        }

        $moved = $saveTeamStatuses->handle($team, $statuses->all(), $moves, $request->user());

        return redirect()->route('admin.teams.statuses.edit', $team)
            ->with('status', "Status tim {$team->name} disimpan".($moved ? " · {$moved} tiket dipindahkan" : ''));
    }
}
