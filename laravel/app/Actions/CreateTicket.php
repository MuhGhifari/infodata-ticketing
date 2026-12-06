<?php

namespace App\Actions;

use App\Enums\Priority;
use App\Enums\TicketEventKind;
use App\Enums\TicketType;
use App\Models\StepTemplate;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Sla\SlaCalculator;
use Illuminate\Support\Facades\DB;

class CreateTicket
{
    public function __construct(
        private GenerateTicketNumber $generateTicketNumber,
        private SlaCalculator $slaCalculator,
    ) {}

    /**
     * @param  array{title: string, type: TicketType, team: Team, priority: Priority, description: string, assignee: ?User}  $data
     */
    public function handle(array $data, User $reporter): Ticket
    {
        return DB::transaction(function () use ($data, $reporter): Ticket {
            $now = now();
            $team = $data['team'];

            $ticket = Ticket::query()->create([
                'number' => $this->generateTicketNumber->handle($data['type'], $team, $now),
                'type' => $data['type'],
                'title' => $data['title'],
                'description' => $data['description'],
                'team_id' => $team->id,
                'status_id' => $team->defaultStatus()->id,
                'priority' => $data['priority'],
                'assignee_id' => $data['assignee']?->id,
                'reporter_id' => $reporter->id,
                'sla_due_at' => $this->slaCalculator->dueAt($data['priority'], $now),
            ]);

            StepTemplate::query()->where('ticket_type', $data['type'])->orderBy('position')->get()
                ->each(fn (StepTemplate $template, int $index) => $ticket->steps()->create([
                    'position' => $index,
                    'text' => $template->text,
                ]));

            $ticket->events()->create(['actor_id' => $reporter->id, 'kind' => TicketEventKind::Created, 'created_at' => $now]);

            if ($data['assignee'] !== null) {
                $ticket->events()->create([
                    'actor_id' => $reporter->id,
                    'kind' => TicketEventKind::Assigned,
                    'payload' => ['to' => $data['assignee']->id],
                    'created_at' => $now,
                ]);
            }

            return $ticket;
        });
    }
}
