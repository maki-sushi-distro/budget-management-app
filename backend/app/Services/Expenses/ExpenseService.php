<?php

namespace App\Services\Expenses;

use App\Domain\Money;
use App\Models\Expense;
use App\Models\User;
use App\Security\BlindIndex;
use App\Security\PayloadCipher;
use App\Security\UserKeyService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

final readonly class ExpenseService
{
    public function __construct(
        private BlindIndex $blindIndex,
        private PayloadCipher $cipher,
        private UserKeyService $keys,
    ) {}

    /** @param array<string, mixed> $filters @return array{items: Collection<int, Expense>, total: int, page: int, per_page: int} */
    public function list(User $user, array $filters): array
    {
        $from = CarbonImmutable::createFromFormat('!Y-m', $filters['month_from'], 'Asia/Manila')->startOfMonth();
        $to = CarbonImmutable::createFromFormat('!Y-m', $filters['month_to'], 'Asia/Manila')->startOfMonth();
        $dek = $this->keys->unwrap($user);
        $lookups = [];
        for ($cursor = $from; $cursor->lessThanOrEqualTo($to); $cursor = $cursor->addMonth()) {
            $lookups[] = $this->blindIndex->forUser($dek, 'expense-month', $cursor->format('Y-m'));
        }

        $query = $user->expenses()->whereIn('month_lookup', $lookups);
        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        $items = $query->get()->filter(function (Expense $expense) use ($user, $filters): bool {
            $fields = $this->decrypt($user, $expense);

            return (! isset($filters['date_from']) || $fields['spent_on'] >= $filters['date_from'])
                && (! isset($filters['date_to']) || $fields['spent_on'] <= $filters['date_to'])
                && (! isset($filters['description']) || str_contains(
                    mb_strtolower((string) ($fields['description'] ?? '')),
                    mb_strtolower($filters['description']),
                ));
        })->sortByDesc(fn (Expense $expense): string => $this->decrypt($user, $expense)['spent_on'])->values();

        $page = $filters['page'] ?? 1;
        $perPage = $filters['per_page'] ?? 25;

        return [
            'items' => $items->slice(($page - 1) * $perPage, $perPage)->values(),
            'total' => $items->count(),
            'page' => $page,
            'per_page' => $perPage,
        ];
    }

    /** @param array<int, string> $months @return Collection<int, Expense> */
    public function inMonths(User $user, array $months): Collection
    {
        $dek = $this->keys->unwrap($user);
        $lookups = array_map(
            fn (string $month): string => $this->blindIndex->forUser($dek, 'expense-month', $month),
            array_values(array_unique($months)),
        );

        return $user->expenses()->whereIn('month_lookup', $lookups)->get();
    }

    /** @param array<string, mixed> $validated */
    public function create(User $user, array $validated): Expense
    {
        $this->ensureOwnedCategory($user, $validated['category_id']);
        $expense = new Expense(['category_id' => $validated['category_id'], 'payload_version' => 1]);
        $expense->id = $expense->newUniqueId();
        $expense->user_id = $user->id;
        $now = now()->toIso8601String();
        $this->encryptFields($user, $expense, [
            'amount' => Money::parse($validated['amount']),
            'spent_on' => $validated['spent_on'],
            'description' => $validated['description'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $expense->save();

        return $expense;
    }

    /** @param array<string, mixed> $validated */
    public function update(User $user, Expense $expense, array $validated): Expense
    {
        $fields = $this->decrypt($user, $expense);
        if (isset($validated['category_id'])) {
            $this->ensureOwnedCategory($user, $validated['category_id']);
            $expense->category_id = $validated['category_id'];
        }
        if (isset($validated['amount'])) {
            $fields['amount'] = Money::parse($validated['amount']);
        }
        if (isset($validated['spent_on'])) {
            $fields['spent_on'] = $validated['spent_on'];
        }
        if (array_key_exists('description', $validated)) {
            $fields['description'] = $validated['description'];
        }
        $fields['updated_at'] = now()->toIso8601String();
        $this->encryptFields($user, $expense, $fields);
        $expense->save();

        return $expense;
    }

    public function delete(User $user, Expense $expense): void
    {
        $expense->delete();
    }

    public function findOwned(User $user, string $id): Expense
    {
        return $user->expenses()->whereKey($id)->firstOrFail();
    }

    /** @return array<string, mixed> */
    public function decrypt(User $user, Expense $expense): array
    {
        return $this->cipher->decrypt(
            $this->keys->unwrap($user), 'expense', $expense->id, $user->id,
            $expense->encrypted_payload, $expense->payload_version,
        );
    }

    /** @param array<string, mixed> $fields */
    private function encryptFields(User $user, Expense $expense, array $fields): void
    {
        $dek = $this->keys->unwrap($user);
        $expense->month_lookup = $this->blindIndex->forUser($dek, 'expense-month', substr($fields['spent_on'], 0, 7));
        $expense->encrypted_payload = $this->cipher->encrypt(
            $dek, 'expense', $expense->id, $user->id, $fields, $expense->payload_version,
        );
    }

    private function ensureOwnedCategory(User $user, string $categoryId): void
    {
        if (! $user->categories()->whereKey($categoryId)->exists()) {
            throw ValidationException::withMessages(['category_id' => ['owned_category_required']]);
        }
    }
}
