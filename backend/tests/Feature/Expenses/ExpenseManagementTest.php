<?php

namespace Tests\Feature\Expenses;

use App\Mail\EmailVerificationOtpMail;
use App\Models\Category;
use App\Models\User;
use App\Security\BlindIndex;
use App\Services\Categories\CategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ExpenseManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_expense_payload_hides_amount_date_description_and_timestamps(): void
    {
        $user = $this->verifiedUser('expense@example.com');
        $category = $this->generalCategory($user);

        $response = $this->postJson('/api/v1/expenses', [
            'category_id' => $category->id,
            'amount' => '123.45',
            'spent_on' => '2026-10-31',
            'description' => 'Private pharmacy purchase',
        ])->assertCreated()
            ->assertJsonPath('data.amount', '123.45')
            ->assertJsonPath('data.spent_on', '2026-10-31');

        $raw = json_encode((array) DB::table('expenses')->where('id', $response->json('data.id'))->first(), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('123.45', $raw);
        $this->assertStringNotContainsString('2026-10-31', $raw);
        $this->assertStringNotContainsString('Private pharmacy purchase', $raw);
    }

    public function test_expense_rejects_future_invalid_money_and_foreign_category(): void
    {
        $owner = $this->verifiedUser('expense-owner@example.com');
        $foreign = $this->generalCategory($owner);
        $this->verifiedUser('expense-attacker@example.com');

        $this->postJson('/api/v1/expenses', [
            'category_id' => $foreign->id,
            'amount' => 12.34,
            'spent_on' => '2099-01-01',
            'description' => 'x',
            'user_id' => $owner->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['amount', 'spent_on', 'request']);

        $this->postJson('/api/v1/expenses', [
            'category_id' => $foreign->id,
            'amount' => '12.34',
            'spent_on' => '2026-10-31',
        ])->assertUnprocessable()->assertJsonValidationErrors('category_id');
    }

    public function test_list_filters_month_range_category_and_description(): void
    {
        $user = $this->verifiedUser('expense-list@example.com');
        $first = $this->generalCategory($user);
        $second = $this->postJson('/api/v1/categories', ['name' => 'Travel', 'type' => 'general'])
            ->assertCreated()->json('data.id');

        $this->createExpense($first->id, '10.00', '2026-09-30', 'Bus fare');
        $this->createExpense($first->id, '20.00', '2026-10-15', 'Lunch meeting');
        $this->createExpense($second, '30.00', '2026-10-20', 'BUS ticket');

        $this->getJson('/api/v1/expenses?month_from=2026-10&month_to=2026-10&category_id='.$second.'&description=bus')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.amount', '30.00');
    }

    public function test_foreign_expense_returns_404_before_key_unwrap(): void
    {
        $owner = $this->verifiedUser('expense-foreign-owner@example.com');
        $category = $this->generalCategory($owner);
        $expenseId = $this->createExpense($category->id, '10.00', '2026-10-15', 'Owner only');
        $owner->dataKey()->update(['wrapped_dek' => 'tampered']);

        $this->verifiedUser('expense-foreign-attacker@example.com');
        $this->patchJson('/api/v1/expenses/'.$expenseId, ['description' => 'Stolen'])->assertNotFound();
        $this->deleteJson('/api/v1/expenses/'.$expenseId)->assertNotFound();
    }

    private function createExpense(string $categoryId, string $amount, string $date, string $description): string
    {
        return $this->postJson('/api/v1/expenses', [
            'category_id' => $categoryId,
            'amount' => $amount,
            'spent_on' => $date,
            'description' => $description,
        ])->assertCreated()->json('data.id');
    }

    private function generalCategory(User $user): Category
    {
        $service = app(CategoryService::class);

        return $user->categories()->get()->first(
            fn (Category $category): bool => $service->decrypt($user, $category)['type'] === 'general',
        ) ?? throw new \RuntimeException('General category not found.');
    }

    private function verifiedUser(string $email): User
    {
        Mail::fake();
        $this->postJson('/api/v1/register', [
            'name' => 'Expense User', 'email' => $email,
            'password' => 'Long secure passphrase!', 'password_confirmation' => 'Long secure passphrase!',
        ])->assertCreated();
        $otp = null;
        Mail::assertSent(EmailVerificationOtpMail::class, function (EmailVerificationOtpMail $mail) use (&$otp): bool {
            $otp = $mail->otp;

            return true;
        });
        $this->postJson('/api/v1/email/verify-otp', ['otp' => $otp])->assertOk();

        return User::query()->where('email_lookup', app(BlindIndex::class)->identity('email', mb_strtolower($email)))->sole();
    }
}
