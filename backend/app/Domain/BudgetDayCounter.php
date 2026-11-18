<?php

namespace App\Domain;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

final class BudgetDayCounter
{
    /** @param array<int, mixed> $weekdays */
    public function count(string $month, array $weekdays): int
    {
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $month) !== 1
            || $weekdays === []
            || count($weekdays) !== count(array_unique($weekdays, SORT_REGULAR))) {
            throw new InvalidArgumentException('Invalid month or weekdays.');
        }

        foreach ($weekdays as $weekday) {
            if (! is_int($weekday) || $weekday < 0 || $weekday > 6) {
                throw new InvalidArgumentException('Weekdays must be unique integers from 0 through 6.');
            }
        }

        $date = CarbonImmutable::createFromFormat('!Y-m-d', $month.'-01', 'Asia/Manila');
        $end = $date->endOfMonth();
        $count = 0;

        while ($date->lessThanOrEqualTo($end)) {
            if (in_array($date->dayOfWeek, $weekdays, true)) {
                $count++;
            }

            $date = $date->addDay();
        }

        return $count;
    }
}
