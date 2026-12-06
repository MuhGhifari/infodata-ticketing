<?php

namespace App\Actions;

use App\Models\TicketCodeSetting;
use App\Models\User;
use App\Support\TicketCode\TicketCodeFormat;
use Illuminate\Validation\ValidationException;

/**
 * Saves a new ticket code format. Only tickets created afterwards use it;
 * existing numbers never change.
 */
class UpdateTicketCodeFormat
{
    /**
     * @throws ValidationException
     */
    public function handle(TicketCodeFormat $format, User $admin): TicketCodeSetting
    {
        $format = new TicketCodeFormat(trim($format->pattern), $format->digits, $format->prefixes);

        if (! $format->isValid()) {
            throw ValidationException::withMessages(['pattern' => $format->errors()]);
        }

        $setting = TicketCodeSetting::current();

        $setting->update([
            'pattern' => $format->pattern,
            'digits' => $format->digits,
            'type_prefixes' => $format->prefixes,
            'updated_by_id' => $admin->id,
        ]);

        return $setting;
    }
}
