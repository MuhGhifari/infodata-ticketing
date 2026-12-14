<?php

namespace App\Actions;

use App\Enums\TicketEventKind;
use App\Models\Ticket;
use App\Models\TicketStep;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Adding, ticking, renaming and removing work steps, each with a history event.
 */
class ManageTicketSteps
{
    public function add(Ticket $ticket, string $text, User $actor): TicketStep
    {
        return DB::transaction(function () use ($ticket, $text, $actor): TicketStep {
            $step = $ticket->steps()->create([
                'position' => (int) $ticket->steps()->max('position') + 1,
                'text' => $text,
            ]);
            $this->log($ticket, $actor, TicketEventKind::StepAdded, ['step' => $text]);

            return $step;
        });
    }

    public function toggle(TicketStep $step, bool $done, User $actor): TicketStep
    {
        if ($step->isDone() === $done) {
            return $step;
        }

        return DB::transaction(function () use ($step, $done, $actor): TicketStep {
            $step->update(['done_at' => $done ? now() : null, 'done_by_id' => $done ? $actor->id : null]);
            $this->log($step->ticket, $actor, $done ? TicketEventKind::StepDone : TicketEventKind::StepUndone, ['step' => $step->text]);

            return $step;
        });
    }

    public function rename(TicketStep $step, string $text, User $actor): TicketStep
    {
        if ($text === $step->text) {
            return $step;
        }

        return DB::transaction(function () use ($step, $text, $actor): TicketStep {
            $this->log($step->ticket, $actor, TicketEventKind::StepRenamed, ['step' => $step->text, 'to' => $text]);
            $step->update(['text' => $text]);

            return $step;
        });
    }

    public function remove(TicketStep $step, User $actor): void
    {
        DB::transaction(function () use ($step, $actor): void {
            $this->log($step->ticket, $actor, TicketEventKind::StepRemoved, ['step' => $step->text]);
            $step->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function log(Ticket $ticket, User $actor, TicketEventKind $kind, array $payload): void
    {
        $ticket->events()->create(['actor_id' => $actor->id, 'kind' => $kind, 'payload' => $payload, 'created_at' => now()]);
        $ticket->touch();
    }
}
