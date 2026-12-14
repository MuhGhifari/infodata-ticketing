<?php

namespace App\View\Composers;

use App\Enums\StatusCategory;
use App\Models\Team;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Gives the sidebar its counts and team list on every page, without each controller repeating the queries.
 */
class SidebarComposer
{
    public function __construct(private Request $request) {}

    public function compose(View $view): void
    {
        $user = $this->request->user();

        if ($user === null) {
            return;
        }

        $active = Ticket::query()
            ->with('status')
            ->whereHas('status', fn ($q) => $q->where('category', '!=', StatusCategory::Done))
            ->get(['id', 'status_id', 'assignee_id', 'created_at', 'sla_due_at', 'sla_paused_at', 'sla_paused_seconds', 'resolved_at']);

        $myTeamIds = $user->teams->pluck('id')->all();

        $view->with([
            'sidebarBreachedCount' => $active->filter(fn (Ticket $ticket): bool => $ticket->sla()->isBreached())->count(),
            'sidebarMineCount' => $active->where('assignee_id', $user->id)->count(),
            'sidebarTeams' => Team::query()->where('is_active', true)->orderBy('name')->get()
                ->sortByDesc(fn (Team $team): bool => in_array($team->id, $myTeamIds, true))->values(),
        ]);
    }
}
