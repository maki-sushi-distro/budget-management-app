<?php

namespace Tests\Feature\Reports;

class WeeklySummaryTest extends ReportTestCase
{
    public function test_week_must_start_sunday_and_excludes_adjacent_saturday_and_sunday(): void
    {
        $this->verifiedUser('weekly-report@example.com');
        $category = $this->generalCategory();
        $this->expense($category, '1.00', '2026-10-03');
        $this->expense($category, '2.00', '2026-10-04');
        $this->expense($category, '3.00', '2026-10-10');
        $this->expense($category, '4.00', '2026-10-11');

        $this->getJson('/api/v1/reports/weekly?week_start=2026-10-04')->assertOk()
            ->assertJsonPath('data.week_end', '2026-10-10')
            ->assertJsonPath('data.total', '5.00')
            ->assertJsonCount(2, 'data.expenses');

        $this->getJson('/api/v1/reports/weekly?week_start=2026-10-05')
            ->assertUnprocessable()->assertJsonValidationErrors('week_start');
    }
}
