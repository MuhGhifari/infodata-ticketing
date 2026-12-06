<?php

namespace App\Http\Controllers;

use App\Enums\Priority;
use App\Enums\StatusCategory;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $team = $request->filled('team') ? Team::query()->where('code', $request->query('team'))->first() : null;

        $tickets = Ticket::query()
            ->with(['status', 'team', 'assignee'])
            ->withProgress()
            ->when($team, fn ($q) => $q->where('team_id', $team->id))
            ->where(fn ($q) => $q
                ->whereHas('status', fn ($s) => $s->where('category', '!=', StatusCategory::Done))
                ->orWhere('resolved_at', '>=', now()->subDays(7)))
            ->get();

        [$active, $done] = $tickets->partition(fn (Ticket $ticket): bool => ! $ticket->isDone());
        $breached = $active->filter(fn (Ticket $t): bool => $t->sla()->isBreached());
        $atRisk = $active->filter(fn (Ticket $t): bool => $t->sla()->isAtRisk());
        $byPriority = fn (Collection $list): array => collect(Priority::cases())
            ->mapWithKeys(fn (Priority $p): array => [$p->value => $list->where('priority', $p)->count()])->all();

        $teams = Team::query()->where('is_active', true)->when($team, fn ($q) => $q->whereKey($team->id))->get()
            ->map(function (Team $t) use ($active, $byPriority): array {
                $list = $active->where('team_id', $t->id);

                return ['team' => $t, 'count' => $list->count(), 'byPriority' => $byPriority($list),
                    'breached' => $list->filter(fn (Ticket $x): bool => $x->sla()->isBreached())->count()];
            })->sortByDesc('count')->values();

        $engineers = User::query()->with('teams')->whereHas('teams', fn ($q) => $team ? $q->whereKey($team->id) : $q)->get()
            ->map(function (User $u) use ($active): array {
                $list = $active->where('assignee_id', $u->id);

                return ['user' => $u, 'count' => $list->count(),
                    'breached' => $list->filter(fn (Ticket $x): bool => $x->sla()->isBreached())->count()];
            })->sortBy([['count', 'desc'], ['breached', 'desc']])->take(7)->values();

        return view('dashboard', [
            'team' => $team,
            'allTeams' => Team::query()->where('is_active', true)->orderBy('name')->get(),
            'activeCount' => $active->count(),
            'activeByPriority' => $byPriority($active),
            'breachedCount' => $breached->count(),
            'atRiskCount' => $atRisk->count(),
            'doneCount' => $done->count(),
            'onTimePercent' => $done->count() ? round($done->filter(fn (Ticket $t): bool => $t->sla()->state->value === 'met')->count() / $done->count() * 100) : 0,
            'teams' => $teams,
            'maxTeamCount' => max(1, $teams->max('count') ?? 0),
            'engineers' => $engineers,
            'maxEngineerCount' => max(1, $engineers->max('count') ?? 0),
            'attention' => $breached->merge($atRisk)->sortBy(fn (Ticket $t) => $t->sla()->dueAt->getTimestamp())->take(7),
        ]);
    }
}
