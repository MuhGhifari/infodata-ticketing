<?php

namespace Database\Seeders;

use App\Models\Holiday;
use Illuminate\Database\Seeder;

class HolidaySeeder extends Seeder
{
    /**
     * Sample holidays from the mockup. Admin keeps the full list (SKB libur nasional
     * and cuti bersama) up to date in Admin → Kebijakan SLA.
     */
    public function run(): void
    {
        $holidays = [
            '2026-12-24' => 'Cuti bersama Natal',
            '2026-12-25' => 'Hari Raya Natal',
            '2027-01-01' => 'Tahun Baru Masehi',
        ];

        foreach ($holidays as $date => $name) {
            if (! Holiday::query()->whereDate('date', $date)->exists()) {
                Holiday::query()->create(['date' => $date, 'name' => $name]);
            }
        }
    }
}
