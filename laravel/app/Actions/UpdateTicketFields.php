<?php

namespace App\Actions;

use App\Enums\Priority;
use App\Enums\TicketEventKind;
use App\Enums\TicketType;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Sla\SlaCalculator;
use Illuminate\Support\Facades\DB;

class UpdateTicketFields
{
    public function __construct(private SlaCalculator $slaCalculator) {}

    /**
     * Applies the changed fields and writes one history event per field.
     *
     * @param  array{title?: string, description?: string, type?: TicketType, priority?: Priority, team?: Team, assignee?: ?User}  $changes
     */
    public function handle(Ticket $ticket, array $changes, User $actor): Ticket
    {
        return DB::transaction(function () use ($ticket, $changes, $actor): Ticket {
            $now = now();
            $event = fn (TicketEventKind $kind, array $payload, ?string $body = null) => $ticket->events()->create([
                'actor_id' => $actor->id,
                'kind' => $kind,
                'body' => $body,
                'payload' => $payload,
                'created_at' => $now,
            ]);

            foreach (['title', 'description'] as $field) {
                if (array_key_exists($field, $changes) && $changes[$field] !== $ticket->{$field}) {
                    $event(TicketEventKind::FieldChanged, ['field' => $field, 'from' => $ticket->{$field}, 'to' => $changes[$field]]);
                    $ticket->{$field} = $changes[$field];
                }
            }

            if (isset($changes['type']) && $changes['type'] !== $ticket->type) {
                $event(TicketEventKind::FieldChanged, ['field' => 'type', 'from' => $ticket->type->value, 'to' => $changes['type']->value]);
                $ticket->type = $changes['type'];
            }

            if (isset($changes['priority']) && $changes['priority'] !== $ticket->priority) {
                $event(TicketEventKind::FieldChanged, ['field' => 'priority', 'from' => $ticket->priority->value, 'to' => $changes['priority']->value]);
                $ticket->priority = $changes['priority'];
                $ticket->sla_due_at = $this->slaCalculator->dueAt($changes['priority'], $ticket->created_at);
            }

            if (isset($changes['team']) && $changes['team']->id !== $ticket->team_id) {
                $this->moveToTeam($ticket, $changes['team'], $event, $now);
            }

            if (array_key_exists('assignee', $changes) && $changes['assignee']?->id !== $ticket->assignee_id) {
                $assignee = $changes['assignee'];
                $assignee !== null
                    ? $event(TicketEventKind::Assigned, ['to' => $assignee->id])
                    : $event(TicketEventKind::FieldChanged, ['field' => 'assignee', 'from' => $ticket->assignee_id, 'to' => null]);
                $ticket->assignee_id = $assignee?->id;
            }

            $ticket->save();
            $ticket->refreshSla();

            return $ticket;
        });
    }

    /**
     * New status = first status of the same category in the new team, else its default.
     * The assignee is cleared when they are not a member of the new team.
     *
     * @param  callable(TicketEventKind, array<string, mixed>, ?string=): mixed  $event
     */
    private function moveToTeam(Ticket $ticket, Team $team, callable $event, \DateTimeInterface $now): void
    {
        $event(TicketEventKind::FieldChanged, ['field' => 'team', 'from' => $ticket->team_id, 'to' => $team->id]);

        $from = $ticket->status;
        $to = $team->firstStatusIn($from->category) ?? $team->defaultStatus();

        ChangeTicketStatus::applyCategoryChange($ticket, $from->category, $to->category, $now);
        $ticket->team()->associate($team);
        $ticket->status()->associate($to);
        $event(TicketEventKind::StatusChanged, ['from' => $from->id, 'to' => $to->id], "Mengikuti alur status tim {$team->name}.");

        if ($ticket->assignee_id !== null && ! $team->members()->whereKey($ticket->assignee_id)->exists()) {
            $event(TicketEventKind::FieldChanged, ['field' => 'assignee', 'from' => $ticket->assignee_id, 'to' => null]);
            $ticket->assignee_id = null;
        }
    }
}
