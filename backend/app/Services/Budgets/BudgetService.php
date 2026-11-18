<?php

namespace App\Services\Budgets;

use App\Domain\BudgetDayCounter;
use App\Domain\Money;
use App\Models\BudgetAllocation;
use App\Models\MonthlyBudget;
use App\Models\User;
use App\Security\BlindIndex;
use App\Security\PayloadCipher;
use App\Security\UserKeyService;
use App\Services\Categories\CategoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class BudgetService
{
    public function __construct(
        private BlindIndex $blindIndex,
        private PayloadCipher $cipher,
        private UserKeyService $keys,
        private CategoryService $categories,
        private BudgetDayCounter $days,
    ) {}

    public function find(User $user, string $month): ?MonthlyBudget
    {
        $lookup = $this->blindIndex->forUser($this->keys->unwrap($user), 'budget-month', $month);

        return $user->monthlyBudgets()->where('month_lookup', $lookup)->first();
    }

    /** @param array<string, mixed> $validated */
    public function upsert(User $user, string $month, array $validated): MonthlyBudget
    {
        return DB::transaction(function () use ($user, $month, $validated): MonthlyBudget {
            $dek = $this->keys->unwrap($user);
            $lookup = $this->blindIndex->forUser($dek, 'budget-month', $month);
            $budget = $user->monthlyBudgets()->where('month_lookup', $lookup)->first() ?? new MonthlyBudget;

            if (! $budget->exists) {
                $budget->id = $budget->newUniqueId();
                $budget->user_id = $user->id;
                $budget->month_lookup = $lookup;
                $budget->payload_version = 1;
            }

            $now = now()->toIso8601String();
            $createdAt = $budget->exists ? $this->decrypt($user, $budget)['created_at'] : $now;
            $budget->encrypted_payload = $this->cipher->encrypt($dek, 'monthly-budget', $budget->id, $user->id, [
                'month' => $month,
                'allowance' => Money::parse($validated['allowance']),
                'daily_meal_amount' => Money::parse($validated['daily_meal_amount']),
                'meal_weekdays' => $validated['meal_weekdays'],
                'created_at' => $createdAt,
                'updated_at' => $now,
            ]);
            $budget->save();
            $budget->allocations()->delete();

            foreach ($validated['allocations'] as $index => $item) {
                $category = $user->categories()->whereKey($item['category_id'])->first();
                if ($category === null || $this->categories->decrypt($user, $category)['type'] !== 'general') {
                    throw ValidationException::withMessages([
                        "allocations.{$index}.category_id" => ['general_category_required'],
                    ]);
                }

                $allocation = new BudgetAllocation(['category_id' => $category->id, 'payload_version' => 1]);
                $allocation->id = $allocation->newUniqueId();
                $allocation->encrypted_payload = $this->cipher->encrypt(
                    $dek,
                    'budget-allocation',
                    $allocation->id,
                    $user->id,
                    ['amount' => Money::parse($item['amount']), 'created_at' => $now, 'updated_at' => $now],
                );
                $budget->allocations()->save($allocation);
            }

            return $budget->load('allocations');
        });
    }

    /** @return array<string, mixed> */
    public function summary(User $user, MonthlyBudget $budget): array
    {
        $fields = $this->decrypt($user, $budget);
        $meal = $this->days->count($fields['month'], $fields['meal_weekdays']) * $fields['daily_meal_amount'];
        $other = $budget->allocations->sum(
            fn (BudgetAllocation $allocation): int => $this->decryptAllocation($user, $allocation)['amount'],
        );
        $allowance = $fields['allowance'];

        return [
            'id' => $budget->id,
            'month' => $fields['month'],
            'allowance' => Money::format($allowance),
            'daily_meal_amount' => Money::format($fields['daily_meal_amount']),
            'meal_weekdays' => $fields['meal_weekdays'],
            'allocations' => $budget->allocations->map(fn (BudgetAllocation $allocation): array => [
                'category_id' => $allocation->category_id,
                'amount' => Money::format($this->decryptAllocation($user, $allocation)['amount']),
            ])->values()->all(),
            'planned_meal' => Money::format($meal),
            'planned_other' => Money::format($other),
            'planning_balance' => Money::format($allowance - $meal - $other),
            'actual_spent' => '0.00',
            'actual_balance' => Money::format($allowance),
            'created_at' => $fields['created_at'],
            'updated_at' => $fields['updated_at'],
        ];
    }

    /** @return array<string, mixed> */
    public function decrypt(User $user, MonthlyBudget $budget): array
    {
        return $this->cipher->decrypt(
            $this->keys->unwrap($user), 'monthly-budget', $budget->id, $user->id,
            $budget->encrypted_payload, $budget->payload_version,
        );
    }

    /** @return array<string, mixed> */
    public function decryptAllocation(User $user, BudgetAllocation $allocation): array
    {
        return $this->cipher->decrypt(
            $this->keys->unwrap($user), 'budget-allocation', $allocation->id, $user->id,
            $allocation->encrypted_payload, $allocation->payload_version,
        );
    }
}
