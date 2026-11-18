<?php

namespace Tests\Feature\Reports;

class MonthlyReportTest extends ReportTestCase
{
    public function test_monthly_report_separates_planning_actual_calendar_and_category_breakdown(): void
    {
        $this->verifiedUser('monthly-report@example.com');
        $category = $this->generalCategory('Health');
        $this->budget('2026-10', $category);
        $this->expense($category, '30.00', '2026-10-05', 'Medicine');

        $this->getJson('/api/v1/reports/monthly?month=2026-10')->assertOk()
            ->assertJsonPath('data.planned_meal', '40.00')
            ->assertJsonPath('data.planned_other', '20.00')
            ->assertJsonPath('data.planning_balance', '40.00')
            ->assertJsonPath('data.actual_spent', '30.00')
            ->assertJsonPath('data.actual_balance', '70.00')
            ->assertJsonPath('data.category_breakdown.0.name', 'Health')
            ->assertJsonPath('data.category_breakdown.0.actual', '30.00')
            ->assertJsonCount(1, 'data.calendar.2026-10-05');
    }

    public function test_historical_edit_and_delete_recalculate_without_snapshot(): void
    {
        $this->verifiedUser('monthly-recalculate@example.com');
        $category = $this->generalCategory();
        $this->budget('2026-10', $category);
        $expense = $this->expense($category, '30.00', '2026-10-05');

        $this->patchJson('/api/v1/expenses/'.$expense, ['amount' => '40.00'])->assertOk();
        $this->getJson('/api/v1/reports/monthly?month=2026-10')->assertOk()
            ->assertJsonPath('data.actual_spent', '40.00');

        $this->deleteJson('/api/v1/expenses/'.$expense)->assertNoContent();
        $this->getJson('/api/v1/reports/monthly?month=2026-10')->assertOk()
            ->assertJsonPath('data.actual_spent', '0.00');
    }
}
