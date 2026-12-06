<?php

namespace Database\Seeders;

use App\Actions\GenerateTicketNumber;
use App\Enums\Priority;
use App\Enums\Role;
use App\Enums\StatusCategory;
use App\Enums\TicketEventKind;
use App\Enums\TicketType;
use App\Models\Status;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\TicketStep;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * The mockup's teams, users and tickets, for a local or demo install only.
 * Demo logins: first name in lowercase with password "demo123" (e.g. rizky / demo123).
 */
class DemoSeeder extends Seeder
{
    /**
     * @var array<string, array{string, string}>
     */
    private const array TEAMS = [
        'NET' => ['Network', '#2563EB'],
        'INF' => ['Server & Infrastruktur', '#0E7490'],
        'DB' => ['Database', '#7C3AED'],
        'APP' => ['Aplikasi', '#DB2777'],
        'HD' => ['Helpdesk', '#EA580C'],
        'SEC' => ['Security', '#15803D'],
    ];

    /**
     * @var array<string, list<array{0: string, 1: string, 2?: string}>>
     */
    private const array FLOWS = [
        'NET' => [['Terbuka', 'open'], ['Dikerjakan', 'active'], ['Menunggu Vendor', 'paused', '#8B5CF6'], ['Verifikasi User', 'paused', '#0EA5E9'], ['Selesai', 'done']],
        'INF' => [['Terbuka', 'open'], ['Dikerjakan', 'active'], ['Menunggu', 'paused'], ['Selesai', 'done']],
        'DB' => [['Terbuka', 'open'], ['Analisis', 'active', '#8B5CF6'], ['Dikerjakan', 'active'], ['Menunggu', 'paused'], ['Selesai', 'done']],
        'APP' => [['Backlog', 'open', '#94A3B8'], ['Dikerjakan', 'active'], ['Testing', 'active', '#06B6D4'], ['Menunggu', 'paused'], ['Rilis / Selesai', 'done']],
        'HD' => [['Terbuka', 'open'], ['Dikerjakan', 'active'], ['Menunggu User', 'paused'], ['Selesai', 'done']],
        'SEC' => [['Terbuka', 'open'], ['Investigasi', 'active', '#7C3AED'], ['Mitigasi', 'active', '#F97316'], ['Menunggu', 'paused'], ['Selesai', 'done']],
    ];

    /**
     * Name, team code, is lead.
     *
     * @var list<array{string, string, bool}>
     */
    private const array USERS = [
        ['Rizky Maulana', 'NET', true], ['Fajar Nugroho', 'NET', false], ['Andi Pratama', 'NET', false],
        ['Hendra Wijaya', 'INF', true], ['Siti Rahmawati', 'INF', false], ['Yoga Saputra', 'INF', false],
        ['Dewi Lestari', 'DB', true], ['Agus Setiawan', 'DB', false],
        ['Maya Sari', 'APP', true], ['Bayu Firmansyah', 'APP', false], ['Putri Anjani', 'APP', false],
        ['Rina Kusuma', 'HD', true], ['Dimas Ardiansyah', 'HD', false],
        ['Lukman Hakim', 'SEC', true], ['Nadia Putri', 'SEC', false],
    ];

    /**
     * Type, title, team code.
     *
     * @var list<array{string, string, string}>
     */
    private const array TICKETS = [
        ['INC', 'Koneksi VPN kantor cabang Surabaya terputus', 'NET'], ['INC', 'Server aplikasi ERP tidak merespons', 'INF'],
        ['INC', 'Email tidak terkirim ke domain eksternal', 'INF'], ['INC', 'Switch core lantai 12 restart berulang', 'NET'],
        ['INC', 'Replikasi database tertinggal 2 jam', 'DB'], ['INC', 'Portal pelanggan menampilkan error 502', 'APP'],
        ['INC', 'Printer jaringan lantai 8 offline', 'HD'], ['INC', 'Backup harian gagal di server FS-02', 'INF'],
        ['INC', 'Akun email direksi terindikasi phishing', 'SEC'], ['INC', 'Query laporan penjualan timeout', 'DB'],
        ['SR', 'Pembuatan akun email untuk 5 karyawan baru', 'HD'], ['SR', 'Akses VPN untuk tim Finance', 'NET'],
        ['SR', 'Instalasi lisensi Microsoft Office di 12 laptop', 'HD'], ['SR', 'Penambahan storage 200 GB untuk VM aplikasi HR', 'INF'],
        ['SR', 'Reset password akun domain', 'HD'], ['SR', 'Akses read-only database untuk tim Audit', 'DB'],
        ['SR', 'Pembuatan user baru di aplikasi absensi', 'APP'], ['CHG', 'Upgrade firmware firewall FortiGate', 'SEC'],
        ['CHG', 'Migrasi database HR ke PostgreSQL 16', 'DB'], ['CHG', 'Penggantian sertifikat SSL wildcard', 'SEC'],
        ['CHG', 'Patch keamanan Windows Server bulan November', 'INF'], ['CHG', 'Penambahan VLAN untuk ruang meeting lantai 15', 'NET'],
        ['CHG', 'Rilis versi 2.4 aplikasi e-Procurement', 'APP'], ['PRB', 'Wi-Fi lantai 10 sering putus saat jam sibuk', 'NET'],
        ['PRB', 'Aplikasi absensi lambat setiap awal bulan', 'APP'], ['PRB', 'Disk server log cepat penuh', 'INF'],
        ['PRB', 'Sinkronisasi Active Directory gagal berulang', 'INF'], ['INC', 'Telepon IP ruang rapat tidak bisa panggilan keluar', 'NET'],
        ['SR', 'Pemasangan monitor tambahan untuk tim Desain', 'HD'], ['INC', 'Login SSO aplikasi CRM gagal untuk sebagian user', 'APP'],
        ['SR', 'Whitelist IP vendor untuk akses API', 'SEC'], ['INC', 'CPU server DB-PROD-01 di atas 95%', 'DB'],
        ['CHG', 'Pemindahan jadwal job backup ke malam hari', 'INF'], ['SR', 'Pembuatan shared folder untuk proyek Menara', 'HD'],
        ['INC', 'Website company profile tidak bisa diakses', 'APP'], ['PRB', 'Gangguan VPN berulang dari cabang Medan', 'NET'],
        ['INC', 'Link internet utama ISP-1 putus, failover ke ISP-2', 'NET'], ['SR', 'Permintaan akses ruang server untuk vendor', 'SEC'],
        ['INC', 'Antrian job ETL malam tidak berjalan', 'DB'], ['SR', 'Perpanjangan lisensi antivirus endpoint', 'SEC'],
    ];

    public function run(GenerateTicketNumber $generateTicketNumber): void
    {
        if (Team::query()->exists()) {
            return;
        }

        $teams = [];

        foreach (self::TEAMS as $code => [$name, $color]) {
            $team = Team::query()->create(['name' => $name, 'code' => $code, 'color' => $color]);

            foreach (self::FLOWS[$code] as $position => $step) {
                $category = StatusCategory::from($step[1]);
                $team->statuses()->create([
                    'label' => $step[0],
                    'category' => $category,
                    'color' => $step[2] ?? $category->defaultColor(),
                    'position' => $position,
                ]);
            }

            $teams[$code] = $team;
        }

        $members = [];

        foreach (self::USERS as [$name, $code, $isLead]) {
            $user = User::query()->create([
                'name' => $name,
                'username' => Str::lower(Str::before($name, ' ')),
                'email' => Str::lower(str_replace(' ', '.', $name)).'@contoh.co.id',
                'password' => 'demo123',
                'role' => $isLead ? Role::Lead : Role::Engineer,
            ]);
            $user->teams()->attach($teams[$code], ['is_lead' => $isLead]);
            $members[$code][] = $user;
        }

        $templates = StepTemplateSeeder::STEPS;
        $now = Carbon::now();

        foreach (self::TICKETS as $index => [$typeValue, $title, $code]) {
            $type = TicketType::from($typeValue);
            $team = $teams[$code];
            $category = fake()->randomElement([StatusCategory::Open, StatusCategory::Active, StatusCategory::Active, StatusCategory::Paused, StatusCategory::Done]);
            /** @var Status $status */
            $status = $team->firstStatusIn($category);
            $priority = fake()->randomElement(Priority::cases());
            $createdAt = $now->copy()->subMinutes((count(self::TICKETS) - $index) * 200 + fake()->numberBetween(0, 120));
            $reporter = fake()->randomElement(array_merge(...array_values($members)));
            $assignee = $category === StatusCategory::Open ? null : fake()->randomElement($members[$code]);

            $ticket = Ticket::query()->create([
                'number' => $generateTicketNumber->handle($type, $team, $createdAt),
                'type' => $type,
                'title' => $title,
                'description' => "{$title}.\n\nContoh data demo.",
                'team_id' => $team->id,
                'status_id' => $status->id,
                'priority' => $priority,
                'assignee_id' => $assignee?->id,
                'reporter_id' => $reporter->id,
                'sla_due_at' => $createdAt->copy()->addHours(match ($priority) {
                    Priority::Critical => 4,
                    Priority::High => 8,
                    Priority::Medium => 72,
                    Priority::Low => 120,
                }),
                'sla_paused_at' => $category === StatusCategory::Paused ? $now->copy()->subHour() : null,
                'resolved_at' => $category === StatusCategory::Done ? $now->copy()->subMinutes(10) : null,
                'resolution_note' => $category === StatusCategory::Done ? 'Masalah selesai dan sudah diverifikasi bersama user.' : null,
            ]);
            $ticket->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();

            $steps = $templates[$type->value];
            $doneCount = match ($category) {
                StatusCategory::Open => 0,
                StatusCategory::Done => count($steps),
                default => fake()->numberBetween(1, count($steps) - 1),
            };

            foreach ($steps as $position => $text) {
                TicketStep::query()->create([
                    'ticket_id' => $ticket->id,
                    'position' => $position,
                    'text' => $text,
                    'done_at' => $position < $doneCount ? $createdAt->copy()->addMinutes(20 * ($position + 1)) : null,
                    'done_by_id' => $position < $doneCount ? $assignee?->id : null,
                ]);
            }

            TicketEvent::query()->create([
                'ticket_id' => $ticket->id,
                'actor_id' => $reporter->id,
                'kind' => TicketEventKind::Created,
                'created_at' => $createdAt,
            ]);
        }
    }
}
