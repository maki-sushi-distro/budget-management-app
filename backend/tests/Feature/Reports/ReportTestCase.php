<?php

namespace Tests\Feature\Reports;

use App\Mail\EmailVerificationOtpMail;
use App\Models\User;
use App\Security\BlindIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

abstract class ReportTestCase extends TestCase
{
    use RefreshDatabase;

    protected function verifiedUser(string $email): User
    {
        Mail::fake();
        $this->postJson('/api/v1/register', [
            'name' => 'Report User', 'email' => $email,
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

    protected function generalCategory(string $name = 'Report General'): string
    {
        return $this->postJson('/api/v1/categories', ['name' => $name, 'type' => 'general'])
            ->assertCreated()->json('data.id');
    }

    protected function budget(string $month, string $categoryId): void
    {
        $this->putJson('/api/v1/budgets/'.$month, [
            'allowance' => '100.00',
            'daily_meal_amount' => '10.00',
            'meal_weekdays' => [0],
            'allocations' => [['category_id' => $categoryId, 'amount' => '20.00']],
        ])->assertOk();
    }

    protected function expense(string $categoryId, string $amount, string $date, string $description = ''): string
    {
        return $this->postJson('/api/v1/expenses', [
            'category_id' => $categoryId, 'amount' => $amount,
            'spent_on' => $date, 'description' => $description,
        ])->assertCreated()->json('data.id');
    }
}
