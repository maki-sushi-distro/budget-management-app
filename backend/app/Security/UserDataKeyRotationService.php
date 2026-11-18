<?php

namespace App\Security;

use App\Models\BudgetAllocation;
use App\Models\Category;
use App\Models\EmailVerificationOtp;
use App\Models\Expense;
use App\Models\MonthlyBudget;
use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class UserDataKeyRotationService
{
    public function __construct(
        private BlindIndex $blindIndex,
        private EncryptionKeyring $keyring,
        private PayloadCipher $cipher,
        private UserKeyService $keys,
    ) {}

    public function rotate(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            $old = $this->keys->unwrap($locked);
            $new = random_bytes(32);

            $identity = $this->decrypt($old, 'user_identity', $locked->id, $locked->id, $locked->identity_payload, $locked->payload_version);
            $locked->identity_payload = $this->encrypt($new, 'user_identity', $locked->id, $locked->id, $identity, $locked->payload_version);
            $locked->save();

            foreach ([
                [EmailVerificationOtp::class, 'email_verification_otp'],
                [PasswordResetOtp::class, 'password_reset_otp'],
            ] as [$model, $type]) {
                $row = $model::query()->where('user_id', $locked->id)->first();
                if ($row !== null) {
                    $fields = $this->decrypt($old, $type, $locked->id, $locked->id, $row->encrypted_payload, $row->payload_version);
                    $row->encrypted_payload = $this->encrypt($new, $type, $locked->id, $locked->id, $fields, $row->payload_version);
                    $row->save();
                }
            }

            foreach (Category::query()->where('user_id', $locked->id)->get() as $category) {
                $fields = $this->decrypt($old, 'category', $category->id, $locked->id, $category->encrypted_payload, $category->payload_version);
                $category->name_lookup = $this->blindIndex->forUser($new, 'category-name', mb_strtolower($fields['name']));
                $category->encrypted_payload = $this->encrypt($new, 'category', $category->id, $locked->id, $fields, $category->payload_version);
                $category->save();
            }

            $budgetIds = [];
            foreach (MonthlyBudget::query()->where('user_id', $locked->id)->get() as $budget) {
                $fields = $this->decrypt($old, 'monthly-budget', $budget->id, $locked->id, $budget->encrypted_payload, $budget->payload_version);
                $budget->month_lookup = $this->blindIndex->forUser($new, 'budget-month', $fields['month']);
                $budget->encrypted_payload = $this->encrypt($new, 'monthly-budget', $budget->id, $locked->id, $fields, $budget->payload_version);
                $budget->save();
                $budgetIds[] = $budget->id;
            }

            foreach (BudgetAllocation::query()->whereIn('monthly_budget_id', $budgetIds)->get() as $allocation) {
                $fields = $this->decrypt($old, 'budget-allocation', $allocation->id, $locked->id, $allocation->encrypted_payload, $allocation->payload_version);
                $allocation->encrypted_payload = $this->encrypt($new, 'budget-allocation', $allocation->id, $locked->id, $fields, $allocation->payload_version);
                $allocation->save();
            }

            foreach (Expense::query()->where('user_id', $locked->id)->get() as $expense) {
                $fields = $this->decrypt($old, 'expense', $expense->id, $locked->id, $expense->encrypted_payload, $expense->payload_version);
                $expense->month_lookup = $this->blindIndex->forUser($new, 'expense-month', substr($fields['spent_on'], 0, 7));
                $expense->encrypted_payload = $this->encrypt($new, 'expense', $expense->id, $locked->id, $fields, $expense->payload_version);
                $expense->save();
            }

            $this->keys->replace($locked, $new, $this->keyring->currentVersion());
        });
    }

    public function verify(User $user): void
    {
        $dek = $this->keys->unwrap($user);
        $this->decrypt($dek, 'user_identity', $user->id, $user->id, $user->identity_payload, $user->payload_version);
        foreach ($user->categories()->get() as $row) {
            $this->decrypt($dek, 'category', $row->id, $user->id, $row->encrypted_payload, $row->payload_version);
        }
        foreach ($user->monthlyBudgets()->with('allocations')->get() as $row) {
            $this->decrypt($dek, 'monthly-budget', $row->id, $user->id, $row->encrypted_payload, $row->payload_version);
            foreach ($row->allocations as $allocation) {
                $this->decrypt($dek, 'budget-allocation', $allocation->id, $user->id, $allocation->encrypted_payload, $allocation->payload_version);
            }
        }
        foreach ($user->expenses()->get() as $row) {
            $this->decrypt($dek, 'expense', $row->id, $user->id, $row->encrypted_payload, $row->payload_version);
        }
    }

    /** @return array<string, mixed> */
    private function decrypt(string $dek, string $type, string $id, string $userId, string $payload, int $version): array
    {
        return $this->cipher->decrypt($dek, $type, $id, $userId, $payload, $version);
    }

    /** @param array<string, mixed> $fields */
    private function encrypt(string $dek, string $type, string $id, string $userId, array $fields, int $version): string
    {
        return $this->cipher->encrypt($dek, $type, $id, $userId, $fields, $version);
    }
}
