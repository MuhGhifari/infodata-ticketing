<?php

namespace App\Support\TicketCode;

use App\Enums\TicketType;
use DateTimeInterface;

/**
 * An admin-defined ticket number format, such as "{JENIS}-{YYYY}-{NO}".
 *
 * {NO} is counted separately for every combination of the other parts, so the
 * "scope key" (the code with {NO} still in it) is what a counter is kept for.
 * A pattern with {YYYY} therefore restarts numbering every year.
 */
final readonly class TicketCodeFormat
{
    public const string DEFAULT_PATTERN = '{JENIS}-{NO}';

    public const int DEFAULT_DIGITS = 6;

    public const int MAX_DIGITS = 10;

    public const int MAX_PREFIX_LENGTH = 10;

    /**
     * Every part a pattern may use, with its Indonesian description.
     *
     * @var array<string, string>
     */
    public const array TOKENS = [
        'JENIS' => 'Kode jenis tiket',
        'TIM' => 'Kode tim',
        'YYYY' => 'Tahun (2026)',
        'YY' => 'Tahun 2 digit (26)',
        'MM' => 'Bulan (01–12)',
        'DD' => 'Tanggal (01–31)',
        'NO' => 'Nomor urut (wajib)',
    ];

    /**
     * @param  array<string, string>  $prefixes  Ticket type value => code, e.g. ['INC' => 'INC']
     */
    public function __construct(
        public string $pattern,
        public int $digits,
        public array $prefixes,
    ) {}

    public static function default(): self
    {
        return new self(self::DEFAULT_PATTERN, self::DEFAULT_DIGITS, self::defaultPrefixes());
    }

    /**
     * @return array<string, string>
     */
    public static function defaultPrefixes(): array
    {
        $prefixes = [];

        foreach (TicketType::cases() as $type) {
            $prefixes[$type->value] = $type->value;
        }

        return $prefixes;
    }

    public function prefixFor(TicketType $type): string
    {
        return $this->prefixes[$type->value] ?? $type->value;
    }

    /**
     * The code with every part filled in except {NO}.
     */
    public function scopeKey(TicketType $type, string $teamCode, DateTimeInterface $createdAt): string
    {
        return (string) preg_replace_callback(
            '/\{(JENIS|TIM|YYYY|YY|MM|DD)\}/',
            fn (array $match): string => match ($match[1]) {
                'JENIS' => $this->prefixFor($type),
                'TIM' => $teamCode,
                'YYYY' => $createdAt->format('Y'),
                'YY' => $createdAt->format('y'),
                'MM' => $createdAt->format('m'),
                'DD' => $createdAt->format('d'),
            },
            $this->pattern,
        );
    }

    public function render(TicketType $type, string $teamCode, DateTimeInterface $createdAt, int $number): string
    {
        return $this->fillNumber($this->scopeKey($type, $teamCode, $createdAt), $number);
    }

    public function fillNumber(string $scopeKey, int $number): string
    {
        return str_replace('{NO}', str_pad((string) $number, $this->digits, '0', STR_PAD_LEFT), $scopeKey);
    }

    public function usesToken(string $token): bool
    {
        return str_contains($this->pattern, '{'.$token.'}');
    }

    /**
     * Validation messages in Indonesian; an empty array means the format is valid.
     *
     * @return list<string>
     */
    public function errors(): array
    {
        $errors = [];
        $pattern = trim($this->pattern);

        if ($pattern === '') {
            return ['Pola kode tidak boleh kosong.'];
        }

        preg_match_all('/\{([^}]*)\}/', $pattern, $matches);

        foreach (array_unique($matches[1]) as $token) {
            if (! array_key_exists($token, self::TOKENS)) {
                $errors[] = "Bagian {{$token}} tidak dikenal.";
            }
        }

        if (substr_count($pattern, '{NO}') !== 1) {
            $errors[] = 'Pola harus berisi {NO} tepat satu kali.';
        }

        $literal = (string) preg_replace('/\{[^}]*\}/', '', $pattern);

        if (preg_match('/[^A-Za-z0-9._-]/', $literal)) {
            $errors[] = 'Pola hanya boleh berisi huruf, angka, pemisah - _ . dan bagian dalam kurung kurawal.';
        }

        if ($this->digits < 1 || $this->digits > self::MAX_DIGITS) {
            $errors[] = 'Jumlah digit harus antara 1 dan '.self::MAX_DIGITS.'.';
        }

        foreach (TicketType::cases() as $type) {
            $prefix = $this->prefixes[$type->value] ?? '';

            if (! preg_match('/^[A-Z0-9]{1,'.self::MAX_PREFIX_LENGTH.'}$/', $prefix)) {
                $errors[] = "Kode jenis {$type->label()} hanya boleh huruf A–Z dan angka, 1–".self::MAX_PREFIX_LENGTH.' karakter.';
            }
        }

        if ($this->usesToken('JENIS') && count(array_unique($this->prefixes)) < count($this->prefixes)) {
            $errors[] = 'Kode jenis tiket tidak boleh sama.';
        }

        return $errors;
    }

    public function isValid(): bool
    {
        return $this->errors() === [];
    }
}
