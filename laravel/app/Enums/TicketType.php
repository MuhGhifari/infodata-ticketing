<?php

namespace App\Enums;

enum TicketType: string
{
    case Incident = 'INC';
    case ServiceRequest = 'SR';
    case Change = 'CHG';
    case Problem = 'PRB';

    public function label(): string
    {
        return match ($this) {
            self::Incident => 'Insiden',
            self::ServiceRequest => 'Permintaan Layanan',
            self::Change => 'Perubahan',
            self::Problem => 'Masalah Berulang',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Incident => 'Gangguan yang membuat layanan terhenti atau menurun.',
            self::ServiceRequest => 'Permintaan rutin: akun, akses, instalasi, perangkat.',
            self::Change => 'Perubahan terencana pada sistem atau infrastruktur.',
            self::Problem => 'Mencari akar masalah dari insiden yang terjadi berulang.',
        };
    }
}
