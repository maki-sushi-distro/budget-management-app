<?php

namespace Tests\Feature\Security;

use App\Mail\EmailVerificationOtpMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PlaintextLeakTest extends TestCase
{
    use RefreshDatabase;

    public function test_raw_database_contains_none_of_the_known_plaintext_fixtures(): void
    {
        Mail::fake();
        $this->postJson('/api/v1/register', [
            'name' => 'Plaintext Sentinel', 'email' => 'sentinel@example.net',
            'password' => 'Never store this password!', 'password_confirmation' => 'Never store this password!',
        ])->assertCreated();
        $otp = null;
        Mail::assertSent(EmailVerificationOtpMail::class, function (EmailVerificationOtpMail $mail) use (&$otp): bool {
            $otp = $mail->otp;

            return true;
        });
        $this->postJson('/api/v1/email/verify-otp', ['otp' => $otp])->assertOk();
        $category = $this->postJson('/api/v1/categories', ['name' => 'Secret Medical', 'type' => 'general'])
            ->assertCreated()->json('data.id');
        $this->postJson('/api/v1/expenses', [
            'category_id' => $category, 'amount' => '987.65', 'spent_on' => '2026-10-02',
            'description' => 'Confidential treatment',
        ])->assertCreated();

        $raw = '';
        foreach (['users', 'email_verification_otps', 'password_reset_otps', 'categories', 'monthly_budgets', 'budget_allocations', 'expenses'] as $table) {
            $raw .= json_encode(DB::table($table)->get(), JSON_THROW_ON_ERROR);
        }
        foreach (['Plaintext Sentinel', 'sentinel@example.net', 'Never store this password!', 'Secret Medical', '987.65', '2026-10-02', 'Confidential treatment'] as $secret) {
            $this->assertStringNotContainsString($secret, $raw);
        }

        $this->assertSame(0, Artisan::call('data:verify-encrypted-storage'));
        $this->assertStringNotContainsString('Confidential treatment', Artisan::output());
    }
}
