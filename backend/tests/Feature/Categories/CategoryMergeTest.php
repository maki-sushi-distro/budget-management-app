<?php

namespace Tests\Feature\Categories;

use App\Mail\EmailVerificationOtpMail;
use App\Models\User;
use App\Security\BlindIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CategoryMergeTest extends TestCase
{
    use RefreshDatabase;

    public function test_unused_category_deletes_but_used_category_requires_merge(): void
    {
        $this->verifiedUser('category-delete@example.com');
        $unused = $this->postJson('/api/v1/categories', ['name' => 'Unused', 'type' => 'general'])->assertCreated()->json('data.id');
        $used = $this->postJson('/api/v1/categories', ['name' => 'Used', 'type' => 'general'])->assertCreated()->json('data.id');
        $this->postJson('/api/v1/expenses', [
            'category_id' => $used, 'amount' => '1.00', 'spent_on' => '2026-10-01',
        ])->assertCreated();

        $this->deleteJson('/api/v1/categories/'.$unused)->assertNoContent();
        $this->deleteJson('/api/v1/categories/'.$used)
            ->assertStatus(409)->assertJsonPath('code', 'category_in_use');
    }

    public function test_category_merge_reassigns_allocations_and_expenses_atomically(): void
    {
        $this->verifiedUser('category-merge@example.com');
        $source = $this->postJson('/api/v1/categories', ['name' => 'Source', 'type' => 'general'])->assertCreated()->json('data.id');
        $target = $this->postJson('/api/v1/categories', ['name' => 'Target', 'type' => 'general'])->assertCreated()->json('data.id');
        $this->postJson('/api/v1/expenses', [
            'category_id' => $source, 'amount' => '3.00', 'spent_on' => '2026-10-01',
        ])->assertCreated();
        $this->putJson('/api/v1/budgets/2026-10', [
            'allowance' => '100.00', 'daily_meal_amount' => '0.00', 'meal_weekdays' => [0],
            'allocations' => [['category_id' => $source, 'amount' => '10.00']],
        ])->assertOk();

        $this->postJson('/api/v1/categories/'.$source.'/merge', ['target_category_id' => $target])
            ->assertNoContent();

        $this->assertDatabaseMissing('categories', ['id' => $source]);
        $this->assertDatabaseHas('expenses', ['category_id' => $target]);
        $this->assertDatabaseHas('budget_allocations', ['category_id' => $target]);
    }

    private function verifiedUser(string $email): User
    {
        Mail::fake();
        $this->postJson('/api/v1/register', [
            'name' => 'Merge User', 'email' => $email,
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
