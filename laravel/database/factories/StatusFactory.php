<?php

namespace Database\Factories;

use App\Enums\StatusCategory;
use App\Models\Status;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Status>
 */
class StatusFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $category = fake()->randomElement(StatusCategory::cases());

        return [
            'team_id' => Team::factory(),
            'label' => fake()->unique()->words(2, true),
            'color' => $category->defaultColor(),
            'category' => $category,
            'position' => 0,
        ];
    }

    public function inCategory(StatusCategory $category): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => $category,
            'color' => $category->defaultColor(),
        ]);
    }
}
