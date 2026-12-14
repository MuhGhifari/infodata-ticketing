<?php

use App\Enums\TicketType;
use App\Support\TicketCode\TicketCodeFormat;

$createdAt = new DateTimeImmutable('2026-12-06 10:00:00');

it('renders the default format like the mockup', function () use ($createdAt) {
    expect(TicketCodeFormat::default()->render(TicketType::Incident, 'NET', $createdAt, 123))->toBe('INC-000123');
});

it('fills every part of a custom pattern', function () use ($createdAt) {
    $format = new TicketCodeFormat('{TIM}-{JENIS}{YY}{MM}{DD}.{NO}', 3, TicketCodeFormat::defaultPrefixes());

    expect($format->render(TicketType::ServiceRequest, 'HD', $createdAt, 7))->toBe('HD-SR261206.007')
        ->and((new TicketCodeFormat('{JENIS}_{YYYY}_{NO}', 4, TicketCodeFormat::defaultPrefixes()))->render(TicketType::Change, 'NET', $createdAt, 12))
        ->toBe('CHG_2026_0012');
});

it('uses the admin-defined code for each ticket type', function () use ($createdAt) {
    $format = new TicketCodeFormat('{JENIS}-{NO}', 4, ['INC' => 'INS', 'SR' => 'REQ', 'CHG' => 'CHG', 'PRB' => 'PRB']);

    expect($format->render(TicketType::Incident, 'NET', $createdAt, 1))->toBe('INS-0001')
        ->and($format->render(TicketType::ServiceRequest, 'NET', $createdAt, 1))->toBe('REQ-0001');
});

it('keeps {NO} in the scope key so counters are kept per combination of the other parts', function () use ($createdAt) {
    $format = new TicketCodeFormat('{JENIS}-{YYYY}-{NO}', 4, TicketCodeFormat::defaultPrefixes());

    expect($format->scopeKey(TicketType::Incident, 'NET', $createdAt))->toBe('INC-2026-{NO}')
        ->and($format->scopeKey(TicketType::Incident, 'NET', new DateTimeImmutable('2027-01-01')))->toBe('INC-2027-{NO}');
});

it('accepts valid formats', function (string $pattern) {
    expect((new TicketCodeFormat($pattern, 6, TicketCodeFormat::defaultPrefixes()))->errors())->toBe([]);
})->with(['{JENIS}-{NO}', '{NO}', '{TIM}.{JENIS}.{YYYY}{MM}.{NO}', 'TKT_{YY}{NO}']);

it('rejects invalid formats', function (string $pattern, string $message) {
    expect((new TicketCodeFormat($pattern, 6, TicketCodeFormat::defaultPrefixes()))->errors())->toContain($message);
})->with([
    'empty' => ['  ', 'Pola kode tidak boleh kosong.'],
    'no number' => ['{JENIS}-{YYYY}', 'Pola harus berisi {NO} tepat satu kali.'],
    'two numbers' => ['{NO}-{NO}', 'Pola harus berisi {NO} tepat satu kali.'],
    'unknown part' => ['{X}-{NO}', 'Bagian {X} tidak dikenal.'],
    'slash' => ['{JENIS}/{NO}', 'Pola hanya boleh berisi huruf, angka, pemisah - _ . dan bagian dalam kurung kurawal.'],
    'space' => ['{JENIS} {NO}', 'Pola hanya boleh berisi huruf, angka, pemisah - _ . dan bagian dalam kurung kurawal.'],
]);

it('rejects bad digit counts and type codes', function () {
    $errors = (new TicketCodeFormat('{JENIS}-{NO}', 11, ['INC' => 'A', 'SR' => 'A', 'CHG' => 'c', 'PRB' => '']))->errors();

    expect($errors)->toContain('Jumlah digit harus antara 1 dan 10.')
        ->toContain('Kode jenis tiket tidak boleh sama.')
        ->toContain('Kode jenis Perubahan hanya boleh huruf A–Z dan angka, 1–10 karakter.');
});
