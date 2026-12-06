<?php

namespace App\Models;

use App\Support\TicketCode\TicketCodeFormat;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The single row holding the Admin's ticket code format (Admin → Kode tiket).
 */
#[Fillable(['pattern', 'digits', 'type_prefixes', 'updated_by_id'])]
class TicketCodeSetting extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'digits' => 'integer',
            'type_prefixes' => 'array',
        ];
    }

    /**
     * The saved row, created with the defaults the first time it is needed.
     */
    public static function current(): self
    {
        $default = TicketCodeFormat::default();

        return self::query()->oldest('id')->firstOr(fn (): self => self::query()->create([
            'pattern' => $default->pattern,
            'digits' => $default->digits,
            'type_prefixes' => $default->prefixes,
        ]));
    }

    public function format(): TicketCodeFormat
    {
        return new TicketCodeFormat(
            $this->pattern,
            $this->digits,
            array_merge(TicketCodeFormat::defaultPrefixes(), $this->type_prefixes ?? []),
        );
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }
}
