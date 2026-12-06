<?php

namespace App\Actions;

use App\Enums\StatusCategory;
use App\Enums\TicketEventKind;
use App\Models\Status;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ChangeTicketStatus
{
    /**
     * Moves a ticket to another status of its team and keeps the SLA data consistent.
     */
    public function handle(Ticket $ticket, Status $to, User $actor, ?string $text = null, bool $completeRemainingSteps = false): Ticket
    {
        if ($to->team_id !== $ticket->team_id) {
            throw new InvalidArgumentException('The status does not belong to the ticket\'s team.');
        }

        return DB::transaction(function () use ($ticket, $to, $actor, $text, $completeRemainingSteps): Ticket {
            $from = $ticket->status;
            $now = now();

            if ($from->is($to)) {
                return $ticket;
            }

            if ($completeRemainingSteps && $to->category === StatusCategory::Done) {
                $ticket->steps()->whereNull('done_at')->get()->each(function ($step) use ($ticket, $actor, $now): void {
                    $step->update(['done_at' => $now, 'done_by_id' => $actor->id]);
                    $ticket->events()->create([
                        'actor_id' => $actor->id,
                        'kind' => TicketEventKind::StepDone,
                        'payload' => ['step' => $step->text],
                        'created_at' => $now,
                    ]);
                });
            }

            if ($ticket->assignee_id === null && $to->category !== StatusCategory::Open) {
                $ticket->assignee_id = $actor->id;
                $ticket->events()->create([
                    'actor_id' => $actor->id,
                    'kind' => TicketEventKind::Assigned,
                    'payload' => ['to' => $actor->id],
                    'created_at' => $now,
                ]);
            }

            self::applyCategoryChange($ticket, $from->category, $to->category, $now, $text);
            $ticket->status()->associate($to);
            $ticket->save();

            $ticket->events()->create([
                'actor_id' => $actor->id,
                'kind' => TicketEventKind::StatusChanged,
                'body' => $text !== null && trim($text) !== '' ? trim($text) : null,
                'payload' => ['from' => $from->id, 'to' => $to->id],
                'created_at' => $now,
            ]);

            $ticket->refreshSla();

            return $ticket;
        });
    }

    /**
     * Pause/resume the SLA clock and set or clear the resolution when the category changes.
     */
    public static function applyCategoryChange(Ticket $ticket, StatusCategory $from, StatusCategory $to, \DateTimeInterface $now, ?string $resolution = null): void
    {
        if ($from === StatusCategory::Paused && $to !== StatusCategory::Paused && $ticket->sla_paused_at !== null) {
            $ticket->sla_paused_seconds += max(0, $now->getTimestamp() - $ticket->sla_paused_at->getTimestamp());
            $ticket->sla_paused_at = null;
        }

        if ($to === StatusCategory::Paused && $ticket->sla_paused_at === null) {
            $ticket->sla_paused_at = $now;
        }

        if ($to === StatusCategory::Done) {
            $ticket->resolved_at ??= $now;

            if ($resolution !== null && trim($resolution) !== '') {
                $ticket->resolution_note = trim($resolution);
            }
        }

        if ($from === StatusCategory::Done && $to !== StatusCategory::Done) {
            $ticket->resolved_at = null;
        }
    }
}
