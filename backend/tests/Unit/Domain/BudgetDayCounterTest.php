<?php

namespace Tests\Unit\Domain;

use App\Domain\BudgetDayCounter;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class BudgetDayCounterTest extends TestCase
{
    public function test_day_counter_handles_february_leap_year_and_sunday_saturday(): void
    {
        $counter = new BudgetDayCounter;

        $this->assertSame(29, $counter->count('2028-02', [0, 1, 2, 3, 4, 5, 6]));
        $this->assertSame(8, $counter->count('2028-02', [0, 6]));
    }

    public function test_weekdays_must_be_unique_integers_between_sunday_and_saturday(): void
    {
        $counter = new BudgetDayCounter;

        foreach ([[0, 0], [-1], [7], ['0']] as $weekdays) {
            try {
                $counter->count('2028-02', $weekdays);
                $this->fail('Invalid weekdays were accepted.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
