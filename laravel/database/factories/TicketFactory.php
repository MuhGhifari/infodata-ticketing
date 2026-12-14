<?php

namespace Database\Factories;

use App\Enums\Priority;
use App\Enums\StatusCategory;
use App\Enums\TicketType;
use App\Models\Status;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketStep;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(TicketType::cases());

        return [
            'number' => $type->value.'-'.Str::upper(Str::random(8)),
            'type' => $type,
            'title' => fake()->sentence(5),
            'description' => fake()->paragraph(),
            'team_id' => Team::factory()->withDefaultStatuses(),
            'status_id' => fn (array $attributes): int => Team::query()->findOrFail($attributes['team_id'])->defaultStatus()->id,
            'priority' => fake()->randomElement(Priority::cases()),
            'assignee_id' => null,
            'reporter_id' => User::factory(),
            'sla_due_at' => now()->addHours(8),
            'sla_paused_seconds' => 0,
        ];
    }

    public function forTeam(Team $team): static
    {
        return $this->state(fn (array $attributes) => [
            'team_id' => $team->id,
            'status_id' => $team->defaultStatus()?->id,
        ]);
    }

    public function inStatusCategory(StatusCategory $category): static
    {
        return $this->state(fn (array $attributes) => [
            'status_id' => fn (array $attributes): int => Team::query()->findOrFail($attributes['team_id'])->firstStatusIn($category)?->id
                ?? Status::factory()->inCategory($category)->create(['team_id' => $attributes['team_id']])->id,
        ]);
    }

    public function paused(): static
    {
        return $this->inStatusCategory(StatusCategory::Paused)->state(fn (array $attributes) => [
            'sla_paused_at' => now()->subHour(),
        ]);
    }

    public function resolved(): static
    {
        return $this->inStatusCategory(StatusCategory::Done)->state(fn (array $attributes) => [
            'resolved_at' => now(),
            'resolution_note' => 'Masalah selesai dan sudah diverifikasi bersama user.',
        ]);
    }

    public function breached(): static
    {
        return $this->state(fn (array $attributes) => [
            'sla_due_at' => now()->subHour(),
        ]);
    }

    public function withSteps(int $total, int $done = 0): static
    {
        return $this->afterCreating(function (Ticket $ticket) use ($total, $done): void {
            for ($position = 0; $position < $total; $position++) {
                TicketStep::query()->create([
                    'ticket_id' => $ticket->id,
                    'position' => $position,
                    'text' => 'Langkah '.($position + 1),
                    'done_at' => $position < $done ? now() : null,
                    'done_by_id' => $position < $done ? $ticket->assignee_id : null,
                ]);
            }
        });
    }
}
