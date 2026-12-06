<?php

namespace App\Actions;

use App\Enums\StatusCategory;
use App\Enums\TicketEventKind;
use App\Models\Status;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaveTeamStatuses
{
    /**
     * Saves a team's whole ordered status list. Removed statuses are archived and their
     * tickets moved to the chosen targets, with a history event by the admin.
     *
     * @param  list<array{id?: ?int, label: string, color: string, category: StatusCategory}>  $statuses
     * @param  array<int, int|string|null>  $moves  removed status id => target status id
     */
    public function handle(Team $team, array $statuses, array $moves, User $admin): int
    {
        return DB::transaction(function () use ($team, $statuses, $moves, $admin): int {
            $now = now();
            $current = $team->statuses()->get()->keyBy('id');
            $saved = [];

            foreach (array_values($statuses) as $position => $row) {
                $status = isset($row['id']) && $current->has($row['id']) ? $current[$row['id']] : new Status(['team_id' => $team->id]);
                $oldCategory = $status->exists ? $status->category : null;
                $status->fill([
                    'label' => trim($row['label']),
                    'color' => $row['color'],
                    'category' => $row['category'],
                    'position' => $position,
                    'archived_at' => null,
                ])->save();
                $saved[$position] = $status;

                if ($oldCategory !== null && $oldCategory !== $status->category) {
                    Ticket::query()->where('status_id', $status->id)->get()
                        ->each(function (Ticket $ticket) use ($oldCategory, $status, $now): void {
                            ChangeTicketStatus::applyCategoryChange($ticket, $oldCategory, $status->category, $now);
                            $ticket->save();
                        });
                }
            }

            $moved = 0;
            $keptIds = collect($saved)->pluck('id')->all();

            foreach ($current->except($keptIds) as $removed) {
                $targetKey = $moves[$removed->id] ?? null;
                $target = $targetKey !== null ? collect($saved)->firstWhere('id', (int) $targetKey) : null;
                $target ??= collect($saved)->firstWhere('category', $removed->category) ?? $team->defaultStatus();

                Ticket::query()->where('status_id', $removed->id)->get()
                    ->each(function (Ticket $ticket) use ($removed, $target, $admin, $now, &$moved): void {
                        ChangeTicketStatus::applyCategoryChange($ticket, $removed->category, $target->category, $now);
                        $ticket->status()->associate($target);
                        $ticket->save();
                        $ticket->events()->create([
                            'actor_id' => $admin->id,
                            'kind' => TicketEventKind::StatusChanged,
                            'body' => 'Status lama dihapus oleh Admin.',
                            'payload' => ['from' => $removed->id, 'to' => $target->id],
                            'created_at' => $now,
                        ]);
                        $moved++;
                    });

                $removed->update(['archived_at' => $now]);
            }

            return $moved;
        });
    }
}
