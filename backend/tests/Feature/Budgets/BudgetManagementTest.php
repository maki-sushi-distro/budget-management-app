<?php

namespace Tests\Feature\Budgets;

use App\Mail\EmailVerificationOtpMail;
use App\Models\Category;
use App\Models\User;
use App\Security\BlindIndex;
use App\Services\Categories\CategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BudgetManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_planning_balance_does_not_change_actual_balance_and_payload_is_encrypted(): void
    {
        $user = $this->verifiedUser('budget@example.com');
        $general = $this->categoryOfType($user, 'general');

        $response = $this->putJson('/api/v1/budgets/2028-02', [
            'allowance' => '500.00',
            'daily_meal_amount' => '10.00',
            'meal_weekdays' => [0, 6],
            'allocations' => [
                ['category_id' => $general->id, 'amount' => '50.00'],
            ],
        ])->assertOk()
            ->assertJsonPath('data.month', '2028-02')
            ->assertJsonPath('data.planned_meal', '80.00')
            ->assertJsonPath('data.planned_other', '50.00')
            ->assertJsonPath('data.planning_balance', '370.00')
            ->assertJsonPath('data.actual_spent', '0.00')
            ->assertJsonPath('data.actual_balance', '500.00');

        $budgetId = $response->json('data.id');
        $rawBudget = json_encode((array) DB::table('monthly_budgets')->where('id', $budgetId)->first(), JSON_THROW_ON_ERROR);
        $rawAllocation = json_encode((array) DB::table('budget_allocations')->where('monthly_budget_id', $budgetId)->first(), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('500.00', $rawBudget);
        $this->assertStringNotContainsString('2028-02', $rawBudget);
        $this->assertStringNotContainsString('50.00', $rawAllocation);

        $this->getJson('/api/v1/budgets/2028-02')->assertOk()
            ->assertJsonPath('data.planning_balance', '370.00');
    }

    public function test_request_rejects_json_numbers_invalid_money_weekdays_and_unknown_fields(): void
    {
        $this->verifiedUser('budget-validation@example.com');

        $this->putJson('/api/v1/budgets/2028-02', [
            'allowance' => 500.00,
            'daily_meal_amount' => '1.001',
            'meal_weekdays' => [0, 0, 7],
            'allocations' => [],
            'unexpected' => true,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['allowance', 'daily_meal_amount', 'meal_weekdays.1', 'meal_weekdays.2', 'request']);
    }

    public function test_foreign_or_meal_allocation_category_is_rejected(): void
    {
        $owner = $this->verifiedUser('budget-owner@example.com');
        $foreign = $this->categoryOfType($owner, 'general');

        $user = $this->verifiedUser('budget-user@example.com');
        $meal = $this->categoryOfType($user, 'meal');
        $payload = [
            'allowance' => '500.00',
            'daily_meal_amount' => '10.00',
            'meal_weekdays' => [1, 2, 3, 4, 5],
            'allocations' => [['category_id' => $meal->id, 'amount' => '20.00']],
        ];

        $this->putJson('/api/v1/budgets/2028-02', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('allocations.0.category_id');

        $payload['allocations'][0]['category_id'] = $foreign->id;
        $this->putJson('/api/v1/budgets/2028-02', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('allocations.0.category_id');
    }

    private function categoryOfType(User $user, string $type): Category
    {
        $service = app(CategoryService::class);

        return $user->categories()->get()->first(
            fn (Category $category): bool => $service->decrypt($user, $category)['type'] === $type,
        ) ?? throw new \RuntimeException('Seeded category not found.');
    }

    private function verifiedUser(string $email): User
    {
        Mail::fake();
        $this->postJson('/api/v1/register', [
            'name' => 'Budget User',
            'email' => $email,
            'password' => 'Long secure passphrase!',
            'password_confirmation' => 'Long secure passphrase!',
        ])->assertCreated();
        $otp = null;
        Mail::assertSent(EmailVerificationOtpMail::class, function (EmailVerificationOtpMail $mail) use (&$otp): bool {
            $otp = $mail->otp;

            return true;
        });
        $this->postJson('/api/v1/email/verify-otp', ['otp' => $otp])->assertOk();

        return User::query()->where(
            'email_lookup',
            app(BlindIndex::class)->identity('email', mb_strtolower($email)),
        )->sole();
    }
}
