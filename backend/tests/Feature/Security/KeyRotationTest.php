<?php

namespace Tests\Feature\Security;

use App\Mail\EmailVerificationOtpMail;
use App\Models\User;
use App\Security\BlindIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class KeyRotationTest extends TestCase
{
    use RefreshDatabase;

    public function test_kek_rewrap_changes_wrapper_without_changing_domain_ciphertext(): void
    {
        $user = $this->verifiedUser('rewrap@example.com');
        $beforeWrapper = $user->dataKey()->value('wrapped_dek');
        $beforeIdentity = $user->identity_payload;
        config(['data-security.keks.v2' => 'base64:MzMzMzMzMzMzMzMzMzMzMzMzMzMzMzMzMzMzMzMzMzM=']);

        $this->assertSame(0, Artisan::call('data:rewrap-user-keys', ['--to' => 'v2']));

        $this->assertNotSame($beforeWrapper, $user->dataKey()->value('wrapped_dek'));
        $this->assertSame('v2', $user->dataKey()->value('kek_version'));
        $this->assertSame($beforeIdentity, $user->fresh()->identity_payload);
    }

    public function test_user_dek_rotation_reencrypts_owned_payloads_and_blind_indexes(): void
    {
        $user = $this->verifiedUser('rotate@example.com');
        $category = $this->postJson('/api/v1/categories', ['name' => 'Rotate Me', 'type' => 'general'])
            ->assertCreated()->json('data.id');
        $this->putJson('/api/v1/budgets/2026-10', [
            'allowance' => '100.00', 'daily_meal_amount' => '0.00', 'meal_weekdays' => [0],
            'allocations' => [['category_id' => $category, 'amount' => '20.00']],
        ])->assertOk();
        $this->postJson('/api/v1/expenses', [
            'category_id' => $category, 'amount' => '10.00', 'spent_on' => '2026-10-01',
        ])->assertCreated();
        $before = [
            'identity' => $user->fresh()->identity_payload,
            'category' => DB::table('categories')->where('id', $category)->first(),
            'budget' => DB::table('monthly_budgets')->first(),
            'allocation' => DB::table('budget_allocations')->first(),
            'expense' => DB::table('expenses')->first(),
        ];

        $this->assertSame(0, Artisan::call('data:rotate-user-key', ['user' => $user->id]));

        $this->assertNotSame($before['identity'], $user->fresh()->identity_payload);
        foreach ([
            'category' => 'categories',
            'budget' => 'monthly_budgets',
            'allocation' => 'budget_allocations',
            'expense' => 'expenses',
        ] as $key => $table) {
            $this->assertNotSame($before[$key]->encrypted_payload, DB::table($table)->value('encrypted_payload'));
        }
        $this->assertNotSame($before['category']->name_lookup, DB::table('categories')->where('id', $category)->value('name_lookup'));
        $this->assertNotSame($before['budget']->month_lookup, DB::table('monthly_budgets')->value('month_lookup'));
        $this->assertNotSame($before['expense']->month_lookup, DB::table('expenses')->value('month_lookup'));
        Auth::forgetGuards();
        $this->getJson('/api/v1/reports/monthly?month=2026-10')->assertOk()
            ->assertJsonPath('data.actual_spent', '10.00');
    }

    public function test_missing_key_version_fails_closed_without_generating_replacement(): void
    {
        $user = $this->verifiedUser('missing-key@example.com');
        $before = $user->dataKey()->value('wrapped_dek');

        $this->assertNotSame(0, Artisan::call('data:rewrap-user-keys', ['--to' => 'missing']));
        $this->assertSame($before, $user->dataKey()->value('wrapped_dek'));
        $this->assertNull(config('data-security.keks.missing'));
    }

    private function verifiedUser(string $email): User
    {
        Mail::fake();
        $this->postJson('/api/v1/register', [
            'name' => 'Sensitive Person', 'email' => $email,
            'password' => 'Unique password value!', 'password_confirmation' => 'Unique password value!',
        ])->assertCreated();
        $otp = null;
        Mail::assertSent(EmailVerificationOtpMail::class, function (EmailVerificationOtpMail $mail) use (&$otp): bool {
            $otp = $mail->otp;

            return true;
        });
        $this->postJson('/api/v1/email/verify-otp', ['otp' => $otp])->assertOk();

        return User::query()->where('email_lookup', app(BlindIndex::class)->identity('email', $email))->sole();
    }
}
