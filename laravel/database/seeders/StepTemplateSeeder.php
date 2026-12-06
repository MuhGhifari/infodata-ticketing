<?php

namespace Database\Seeders;

use App\Enums\TicketType;
use App\Models\StepTemplate;
use Illuminate\Database\Seeder;

class StepTemplateSeeder extends Seeder
{
    /**
     * Default work steps per ticket type, taken from the mockup.
     *
     * @var array<string, list<string>>
     */
    public const array STEPS = [
        'INC' => ['Identifikasi & konfirmasi gangguan', 'Diagnosa penyebab', 'Pemulihan / workaround', 'Verifikasi dengan user', 'Dokumentasi penyebab'],
        'SR' => ['Verifikasi permintaan & persetujuan', 'Kerjakan permintaan', 'Konfirmasi ke pemohon'],
        'CHG' => ['Rencana & jadwal perubahan', 'Persetujuan perubahan', 'Backup & rencana rollback', 'Eksekusi perubahan', 'Verifikasi pasca-perubahan'],
        'PRB' => ['Kumpulkan insiden terkait', 'Analisis akar masalah', 'Solusi permanen', 'Pemantauan setelah perbaikan'],
    ];

    public function run(): void
    {
        if (StepTemplate::query()->exists()) {
            return;
        }

        foreach (TicketType::cases() as $type) {
            foreach (self::STEPS[$type->value] as $position => $text) {
                StepTemplate::query()->create(['ticket_type' => $type, 'position' => $position, 'text' => $text]);
            }
        }
    }
}
