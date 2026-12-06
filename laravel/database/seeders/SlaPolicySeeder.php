<?php

namespace Database\Seeders;

use App\Enums\Priority;
use App\Enums\SlaUnit;
use App\Models\SlaPolicy;
use Illuminate\Database\Seeder;

class SlaPolicySeeder extends Seeder
{
    /**
     * The proposed defaults from PLAN.md; Admin can change them later.
     */
    public function run(): void
    {
        $policies = [
            [Priority::Critical, 4, SlaUnit::Hours],
            [Priority::High, 8, SlaUnit::Hours],
            [Priority::Medium, 3, SlaUnit::BusinessDays],
            [Priority::Low, 5, SlaUnit::BusinessDays],
        ];

        foreach ($policies as [$priority, $amount, $unit]) {
            SlaPolicy::query()->firstOrCreate(['priority' => $priority], ['amount' => $amount, 'unit' => $unit]);
        }
    }
}
