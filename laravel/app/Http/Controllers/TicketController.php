<?php

namespace App\Http\Controllers;

use App\Actions\CreateTicket;
use App\Actions\UpdateTicketFields;
use App\Enums\TicketEventKind;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Models\Status;
use App\Models\StepTemplate;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\User;
use App\Support\TicketFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $filters = TicketFilters::fromRequest($request);
        $tickets = $filters->sort($filters->filterSla(
            $filters->apply(Ticket::query()->with(['status', 'team', 'assignee'])->withProgress(), $request->user())->get()
        ));

        return view('tickets.index', [
            'filters' => $filters,
            'tickets' => $tickets,
            'totalCount' => Ticket::query()->count(),
            'teams' => Team::query()->where('is_active', true)->orderBy('name')->get(),
            'assignees' => User::query()->whereHas('teams', fn ($q) => $filters->team ? $q->whereKey($filters->team->id) : $q)->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View|string
    {
        $teams = Team::query()->where('is_active', true)->with('members')->orderBy('name')->get();
        $team = $teams->firstWhere('code', $request->query('team'))
            ?? $teams->firstWhere('id', $request->user()->teams->first()?->id)
            ?? $teams->first();

        return view('tickets.create', [
            'teams' => $teams,
            'selectedTeam' => $team,
            'stepCounts' => StepTemplate::query()->selectRaw('ticket_type, count(*) as total')->groupBy('ticket_type')->pluck('total', 'ticket_type'),
        ])->fragmentIf($request->header('X-Modal') === '1', 'form');
    }

    public function store(StoreTicketRequest $request, CreateTicket $createTicket): RedirectResponse|JsonResponse
    {
        $ticket = $createTicket->handle($request->ticketData(), $request->user());

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => "Tiket {$ticket->number} dibuat", 'url' => route('tickets.show', $ticket)]);
        }

        return redirect()->route('tickets.show', $ticket)->with('status', "Tiket {$ticket->number} dibuat");
    }

    public function show(Request $request, Ticket $ticket): View|string
    {
        $ticket->load(['team.members', 'team.statuses', 'status', 'assignee', 'reporter', 'steps.doneBy', 'events.actor']);

        return view('tickets.show', [
            'ticket' => $ticket,
            'teams' => Team::query()->where('is_active', true)->withCount('members')->orderBy('name')->get(),
            'statusNames' => Status::query()->whereIn('id', $this->statusIdsIn($ticket->events))->pluck('label', 'id'),
            'eventUsers' => User::query()->whereIn('id', $ticket->events->pluck('payload.to')->filter(fn ($id) => is_int($id)))->pluck('name', 'id'),
            'teamNames' => Team::query()->pluck('name', 'id'),
        ])->fragmentIf($request->header('X-Drawer') === '1', 'detail');
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket, UpdateTicketFields $updateTicketFields): RedirectResponse|JsonResponse
    {
        $changes = $request->changes();
        $updateTicketFields->handle($ticket, $changes, $request->user());

        $message = array_key_exists('priority', $changes) ? 'Prioritas diubah, batas SLA dihitung ulang' : 'Perubahan disimpan';

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return redirect()->route('tickets.show', $ticket)->with('status', $message);
    }

    /**
     * @param  Collection<int, TicketEvent>  $events
     * @return list<int>
     */
    private function statusIdsIn(Collection $events): array
    {
        return $events->where('kind', TicketEventKind::StatusChanged)
            ->flatMap(fn ($event) => [$event->payload['from'] ?? null, $event->payload['to'] ?? null])
            ->filter()->unique()->values()->all();
    }
}
