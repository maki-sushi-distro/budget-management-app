<?php

namespace Tests\Feature\Auth;

use App\Mail\EmailVerificationOtpMail;
use App\Models\User;
use App\Security\UserIdentityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_stores_no_plain_identity_or_otp_and_returns_verification_required(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/v1/register', [
            'name' => 'Alex Rivera',
            'email' => 'Alex.Rivera@university.edu.ph',
            'password' => 'Long secure passphrase!',
            'password_confirmation' => 'Long secure passphrase!',
        ]);

        $response->assertCreated()->assertExactJson(['status' => 'verification_required']);
        $this->assertAuthenticated();

        $user = User::query()->sole();
        $identity = app(UserIdentityService::class)->decrypt($user);
        $otp = null;

        Mail::assertSent(EmailVerificationOtpMail::class, function (EmailVerificationOtpMail $mail) use (&$otp): bool {
            $otp = $mail->otp;

            return $mail->hasTo('alex.rivera@university.edu.ph');
        });

        $this->assertSame('Alex Rivera', $identity['name']);
        $this->assertSame('alex.rivera@university.edu.ph', $identity['email']);
        $this->assertFalse($identity['email_verified']);
        $this->assertTrue(Hash::check('Long secure passphrase!', $identity['password_hash']));
        $this->assertDatabaseCount('categories', 0);

        $storedUser = json_encode((array) DB::table('users')->first(), JSON_THROW_ON_ERROR);
        $storedOtp = json_encode((array) DB::table('email_verification_otps')->first(), JSON_THROW_ON_ERROR);

        foreach (['Alex Rivera', 'alex.rivera@university.edu.ph', 'Long secure passphrase!', $identity['password_hash']] as $plain) {
            $this->assertStringNotContainsString($plain, $storedUser);
        }
        $this->assertNotNull($otp);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $otp);
        $this->assertStringNotContainsString($otp, $storedOtp);
    }

    public function test_registration_rejects_unknown_fields_and_passwords_outside_allowed_length(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/register', [
            'name' => 'Alex',
            'email' => 'alex@example.net',
            'password' => 'too-short',
            'password_confirmation' => 'too-short',
            'is_admin' => true,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['password', 'request']);

        $this->assertDatabaseCount('users', 0);
        Mail::assertNothingSent();
    }

    public function test_registration_rejects_non_string_identity_fields_without_creating_an_account(): void
    {
        Mail::fake();
        foreach (['name' => ['unexpected'], 'email' => ['unexpected']] as $field => $value) {
            $this->postJson('/api/v1/register', array_replace([
                'name' => 'QA Student', 'email' => 'types@example.test',
                'password' => 'Long secure passphrase!', 'password_confirmation' => 'Long secure passphrase!',
            ], [$field => $value]))->assertUnprocessable()->assertJsonValidationErrors([$field]);
        }
        $this->assertDatabaseCount('users', 0);
        Mail::assertNothingSent();
    }
}
