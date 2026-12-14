<?php

namespace Database\Seeders;

use App\Models\TicketCodeSetting;
use Illuminate\Database\Seeder;

class TicketCodeSettingSeeder extends Seeder
{
    /**
     * Creates the default format ({JENIS}-{NO}, 6 digits) if none is saved yet.
     */
    public function run(): void
    {
        TicketCodeSetting::current();
    }
}
