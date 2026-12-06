<?php

namespace App\Actions;

use App\Enums\TicketType;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketCodeSetting;
use App\Models\TicketCounter;
use App\Support\TicketCode\TicketCodeFormat;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/**
 * Takes the next ticket number in the Admin's current code format.
 *
 * Call it inside the ticket-creation transaction: the counter row stays locked
 * until that transaction commits, so two tickets can never get the same number.
 */
class GenerateTicketNumber
{
    public function handle(TicketType $type, Team $team, DateTimeInterface $createdAt, ?TicketCodeFormat $format = null): string
    {
        $format ??= TicketCodeSetting::current()->format();
        $scopeKey = $format->scopeKey($type, $team->code, $createdAt);

        return DB::transaction(function () use ($format, $scopeKey): string {
            TicketCounter::query()->insertOrIgnore([
                'scope_key' => $scopeKey,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $counter = TicketCounter::query()->where('scope_key', $scopeKey)->lockForUpdate()->firstOrFail();
            $number = $counter->last_number;

            do {
                $code = $format->fillNumber($scopeKey, ++$number);
            } while (Ticket::query()->where('number', $code)->exists());

            $counter->update(['last_number' => $number]);

            return $code;
        });
    }

    /**
     * The number the next ticket would get, without taking it. Used for the preview.
     */
    public function preview(TicketType $type, string $teamCode, DateTimeInterface $createdAt, TicketCodeFormat $format): string
    {
        $scopeKey = $format->scopeKey($type, $teamCode, $createdAt);
        $number = (int) TicketCounter::query()->where('scope_key', $scopeKey)->value('last_number');

        do {
            $code = $format->fillNumber($scopeKey, ++$number);
        } while (Ticket::query()->where('number', $code)->exists());

        return $code;
    }
}
