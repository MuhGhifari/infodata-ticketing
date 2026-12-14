<?php

namespace Database\Factories;

use App\Enums\StatusCategory;
use App\Models\Status;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'code' => fake()->unique()->regexify('[A-Z]{3}'),
            'color' => fake()->hexColor(),
            'is_active' => true,
        ];
    }

    /**
     * The four statuses from the brief: Terbuka → Dikerjakan ⇄ Menunggu → Selesai.
     */
    public function withDefaultStatuses(): static
    {
        return $this->afterCreating(function (Team $team): void {
            $flow = [
                ['Terbuka', StatusCategory::Open],
                ['Dikerjakan', StatusCategory::Active],
                ['Menunggu', StatusCategory::Paused],
                ['Selesai', StatusCategory::Done],
            ];

            foreach ($flow as $position => [$label, $category]) {
                Status::factory()->for($team)->create([
                    'label' => $label,
                    'category' => $category,
                    'color' => $category->defaultColor(),
                    'position' => $position,
                ]);
            }
        });
    }
}
