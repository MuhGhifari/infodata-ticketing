<?php

namespace App\Support\Sla;

use Carbon\CarbonImmutable;

/**
 * Working hours and holidays, used to count SLA time in business days.
 */
final readonly class BusinessCalendar
{
    /**
     * @param  list<int>  $workingDays  ISO weekdays (1 = Monday)
     * @param  list<string>  $holidays  Y-m-d dates
     */
    public function __construct(
        public string $start = '08:00',
        public string $end = '17:00',
        public array $workingDays = [1, 2, 3, 4, 5],
        public array $holidays = [],
        public string $timezone = 'Asia/Jakarta',
    ) {}

    public function hoursPerDay(): float
    {
        [$startHour, $startMinute] = array_map('intval', explode(':', $this->start));
        [$endHour, $endMinute] = array_map('intval', explode(':', $this->end));

        return (($endHour * 60 + $endMinute) - ($startHour * 60 + $startMinute)) / 60;
    }

    public function isWorkingDay(CarbonImmutable $date): bool
    {
        return in_array($date->dayOfWeekIso, $this->workingDays, true)
            && ! in_array($date->format('Y-m-d'), $this->holidays, true);
    }

    /**
     * Adds working minutes to a moment, skipping nights, weekends and holidays.
     */
    public function addWorkingMinutes(CarbonImmutable $from, int $minutes): CarbonImmutable
    {
        $cursor = $from->setTimezone($this->timezone);
        $remaining = $minutes;

        for ($guard = 0; $guard < 3660; $guard++) {
            $dayStart = $cursor->setTimeFromTimeString($this->start);
            $dayEnd = $cursor->setTimeFromTimeString($this->end);

            if (! $this->isWorkingDay($cursor) || $cursor->greaterThanOrEqualTo($dayEnd)) {
                $cursor = $cursor->addDay()->setTimeFromTimeString($this->start);

                continue;
            }

            if ($cursor->lessThan($dayStart)) {
                $cursor = $dayStart;
            }

            $available = (int) $cursor->diffInMinutes($dayEnd, true);

            if ($remaining <= $available) {
                return $cursor->addMinutes($remaining);
            }

            $remaining -= $available;
            $cursor = $cursor->addDay()->setTimeFromTimeString($this->start);
        }

        return $cursor;
    }
}
