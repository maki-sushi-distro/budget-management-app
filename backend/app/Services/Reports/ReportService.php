<?php

namespace App\Services\Reports;

use App\Domain\Money;
use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use App\Services\Budgets\BudgetService;
use App\Services\Categories\CategoryService;
use App\Services\Expenses\ExpenseService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Exceptions\HttpResponseException;

final readonly class ReportService
{
    public function __construct(
        private BudgetService $budgets,
        private ExpenseService $expenses,
        private CategoryService $categories,
    ) {}

    /** @return array<string, mixed> */
    public function monthly(User $user, string $month): array
    {
        $budget = $this->budgets->find($user, $month);
        if ($budget === null) {
            throw new HttpResponseException(response()->json(['code' => 'budget_not_configured'], 404));
        }

        $budget->load('allocations');
        $summary = $this->budgets->summary($user, $budget);
        $expenseRows = $this->expenses->inMonths($user, [$month]);
        $actualTotal = 0;
        $actualByCategory = [];
        $calendar = [];

        foreach ($expenseRows as $expense) {
            $fields = $this->expenses->decrypt($user, $expense);
            $actualTotal += $fields['amount'];
            $actualByCategory[$expense->category_id] = ($actualByCategory[$expense->category_id] ?? 0) + $fields['amount'];
            $calendar[$fields['spent_on']][] = $this->expenseArray($expense, $fields);
        }
        ksort($calendar);

        $plannedByCategory = [];
        foreach ($budget->allocations as $allocation) {
            $plannedByCategory[$allocation->category_id] = $this->budgets->decryptAllocation($user, $allocation)['amount'];
        }

        $categoryIds = array_values(array_unique(array_merge(array_keys($plannedByCategory), array_keys($actualByCategory))));
        $categoryRows = $user->categories()->whereKey($categoryIds)->get()->keyBy('id');
        $breakdown = [];
        foreach ($categoryIds as $categoryId) {
            /** @var Category|null $category */
            $category = $categoryRows->get($categoryId);
            if ($category === null) {
                continue;
            }
            $fields = $this->categories->decrypt($user, $category);
            $breakdown[] = [
                'category_id' => $categoryId,
                'name' => $fields['name'],
                'type' => $fields['type'],
                'planned' => Money::format($plannedByCategory[$categoryId] ?? 0),
                'actual' => Money::format($actualByCategory[$categoryId] ?? 0),
            ];
        }

        $summary['actual_spent'] = Money::format($actualTotal);
        $summary['actual_balance'] = Money::format(Money::parse($summary['allowance']) - $actualTotal);
        $summary['category_breakdown'] = $breakdown;
        $summary['calendar'] = $calendar;

        return $summary;
    }

    /** @return array<string, mixed> */
    public function weekly(User $user, string $weekStart): array
    {
        $start = CarbonImmutable::createFromFormat('!Y-m-d', $weekStart, 'Asia/Manila');
        $end = $start->addDays(6);
        $months = [$start->format('Y-m'), $end->format('Y-m')];
        $rows = [];
        $total = 0;

        foreach ($this->expenses->inMonths($user, $months) as $expense) {
            $fields = $this->expenses->decrypt($user, $expense);
            if ($fields['spent_on'] < $weekStart || $fields['spent_on'] > $end->format('Y-m-d')) {
                continue;
            }
            $total += $fields['amount'];
            $rows[] = $this->expenseArray($expense, $fields);
        }

        usort($rows, fn (array $left, array $right): int => $left['spent_on'] <=> $right['spent_on']);

        return [
            'week_start' => $weekStart,
            'week_end' => $end->format('Y-m-d'),
            'total' => Money::format($total),
            'expenses' => $rows,
        ];
    }

    /** @return array<string, mixed> */
    public function dashboard(User $user, string $month): array
    {
        return $this->monthly($user, $month);
    }

    /** @param array<string, mixed> $fields @return array<string, mixed> */
    private function expenseArray(Expense $expense, array $fields): array
    {
        return [
            'id' => $expense->id,
            'category_id' => $expense->category_id,
            'amount' => Money::format($fields['amount']),
            'spent_on' => $fields['spent_on'],
            'description' => $fields['description'],
        ];
    }
}
