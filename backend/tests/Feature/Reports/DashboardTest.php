<?php

namespace Tests\Feature\Reports;

class DashboardTest extends ReportTestCase
{
    public function test_dashboard_reuses_monthly_actuals(): void
    {
        $this->verifiedUser('dashboard@example.com');
        $category = $this->generalCategory();
        $this->budget('2026-10', $category);
        $this->expense($category, '125.00', '2026-10-20');

        $this->getJson('/api/v1/dashboard?month=2026-10')->assertOk()
            ->assertJsonPath('data.actual_spent', '125.00')
            ->assertJsonPath('data.actual_balance', '-25.00')
            ->assertJsonPath('data.planning_balance', '40.00');
    }

    public function test_missing_budget_returns_budget_not_configured(): void
    {
        $this->verifiedUser('dashboard-missing@example.com');

        $this->getJson('/api/v1/dashboard?month=2026-10')->assertNotFound()
            ->assertJsonPath('code', 'budget_not_configured');
        $this->getJson('/api/v1/reports/monthly?month=2026-10')->assertNotFound()
            ->assertJsonPath('code', 'budget_not_configured');
    }
}
