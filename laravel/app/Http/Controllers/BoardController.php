<?php

namespace App\Http\Controllers;

use App\Enums\StatusCategory;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use App\Support\TicketFilters;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BoardController extends Controller
{
    /**
     * One team's board (a column per status), or all teams grouped by category.
     */
    public function __invoke(Request $request, ?Team $team = null): View
    {
        $filters = TicketFilters::fromRequest($request);
        $filters->team = $team;

        $tickets = $filters->filterSla(
            $filters->apply(Ticket::query()->with(['status', 'team', 'assignee'])->withProgress(), $request->user())->get()
        );

        $sortTickets = fn ($list, bool $done) => $done
            ? $list->sortByDesc(fn (Ticket $t) => $t->resolved_at?->getTimestamp())->values()
            : $list->sortBy(fn (Ticket $t) => $t->sla()->dueAt->getTimestamp())->values();

        if ($team !== null) {
            $columns = $team->statuses->map(fn ($status): array => [
                'key' => (string) $status->id,
                'label' => $status->label,
                'color' => $status->color,
                'category' => $status->category->value,
                'tickets' => $sortTickets($tickets->where('status_id', $status->id), $status->category === StatusCategory::Done),
            ]);
        } else {
            $columns = collect(StatusCategory::cases())->map(fn (StatusCategory $category): array => [
                'key' => 'cat:'.$category->value,
                'label' => $category->label(),
                'color' => $category->defaultColor(),
                'category' => $category->value,
                'tickets' => $sortTickets($tickets->filter(fn (Ticket $t): bool => $t->status->category === $category), $category === StatusCategory::Done),
            ]);
        }

        return view('board.index', [
            'team' => $team,
            'filters' => $filters,
            'columns' => $columns,
            'teams' => Team::query()->where('is_active', true)->orderBy('name')->get(),
            'assignees' => User::query()->whereHas('teams', fn ($q) => $team ? $q->whereKey($team->id) : $q)->orderBy('name')->get(),
        ]);
    }
}
