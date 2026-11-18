<?php

namespace Tests\Feature\Auth;

use App\Mail\EmailVerificationOtpMail;
use App\Mail\PasswordResetOtpMail;
use App\Models\PasswordResetOtp;
use App\Models\User;
use App\Security\BlindIndex;
use App\Security\PayloadCipher;
use App\Security\UserIdentityService;
use App\Security\UserKeyService;
use App\Services\Auth\GoogleAuthenticationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_response_is_identical_for_unknown_google_only_throttled_and_manual_accounts(): void
    {
        $manual = $this->manualUser('person@any-domain.co.uk');
        $google = GoogleUser::fake([
            'id' => 'google-only-reset',
            'email' => 'google-only@example.net',
            'email_verified' => true,
        ]);
        app(GoogleAuthenticationService::class)->authenticate($google);
        $this->endCurrentSession();
        Mail::fake();

        $unknown = $this->postJson('/api/v1/password/forgot', ['email' => 'unknown@example.net']);
        $googleOnly = $this->postJson('/api/v1/password/forgot', ['email' => 'google-only@example.net']);
        $eligible = $this->postJson('/api/v1/password/forgot', ['email' => 'person@any-domain.co.uk']);
        $throttled = $this->postJson('/api/v1/password/forgot', ['email' => 'person@any-domain.co.uk']);

        foreach ([$unknown, $googleOnly, $eligible, $throttled] as $response) {
            $response->assertAccepted()->assertExactJson(['status' => 'reset_if_eligible']);
            $this->assertSame($unknown->json(), $response->json());
        }
        Mail::assertSentCount(1);
        Mail::assertSent(PasswordResetOtpMail::class, fn (PasswordResetOtpMail $mail): bool => $mail->hasTo('person@any-domain.co.uk'));
        $this->assertDatabaseHas('password_reset_otps', ['user_id' => $manual->id]);
    }

    public function test_forgot_password_is_limited_to_five_requests_per_minute_per_client(): void
    {
        Mail::fake();

        for ($request = 1; $request <= 5; $request++) {
            $this->postJson('/api/v1/password/forgot', [
                'email' => "unknown{$request}@example.net",
            ])->assertAccepted();
        }

        $this->postJson('/api/v1/password/forgot', [
            'email' => 'another-unknown@example.net',
        ])->assertTooManyRequests();

        Mail::assertNothingSent();
    }

    public function test_reset_otp_enforces_attempt_limit_cooldown_and_expiry(): void
    {
        $user = $this->manualUser('limits@example.org');
        $this->endCurrentSession();
        $firstOtp = $this->requestReset('limits@example.org');
        $wrong = $firstOtp === '000000' ? '111111' : '000000';

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/v1/password/verify-otp', [
                'email' => 'limits@example.org',
                'otp' => $wrong,
            ])->assertUnprocessable();
        }
        $this->postJson('/api/v1/password/verify-otp', [
            'email' => 'limits@example.org',
            'otp' => $firstOtp,
        ])->assertUnprocessable()->assertJsonPath('errors.otp.0', 'otp_attempts_exhausted');

        $this->travel(61)->seconds();
        $secondOtp = $this->requestReset('limits@example.org');
        $row = PasswordResetOtp::query()->whereBelongsTo($user)->sole();
        $dek = app(UserKeyService::class)->unwrap($user);
        $cipher = app(PayloadCipher::class);
        $fields = $cipher->decrypt($dek, 'password_reset_otp', $user->id, $user->id, $row->encrypted_payload, 1);
        $fields['expires_at'] = now()->subSecond()->toIso8601String();
        $row->update(['encrypted_payload' => $cipher->encrypt(
            $dek,
            'password_reset_otp',
            $user->id,
            $user->id,
            $fields,
        )]);

        $this->postJson('/api/v1/password/verify-otp', [
            'email' => 'limits@example.org',
            'otp' => $secondOtp,
        ])->assertUnprocessable()->assertJsonPath('errors.otp.0', 'otp_expired');
    }

    public function test_valid_otp_is_single_use_and_grant_is_bound_to_session_purpose_and_auth_version(): void
    {
        $user = $this->manualUser('grant@example.org');
        $this->endCurrentSession();

        $this->postJson('/api/v1/password/reset', [
            'password' => 'Replacement secure pass!',
            'password_confirmation' => 'Replacement secure pass!',
        ])->assertUnprocessable()->assertJsonPath('errors.password.0', 'reset_grant_invalid');

        $otp = $this->requestReset('grant@example.org');
        $verification = $this->postJson('/api/v1/password/verify-otp', [
            'email' => 'grant@example.org',
            'otp' => $otp,
        ])->assertOk()->assertExactJson(['status' => 'otp_verified']);
        $this->carrySessionCookie($verification);
        $this->assertDatabaseMissing('password_reset_otps', ['user_id' => $user->id]);

        $this->postJson('/api/v1/password/verify-otp', [
            'email' => 'grant@example.org',
            'otp' => $otp,
        ])->assertUnprocessable();

        $grant = session('password_reset_grant');
        $this->assertSame('password-reset', $grant['purpose']);
        session()->put('password_reset_grant', [...$grant, 'purpose' => 'wrong-purpose']);
        session()->save();
        $this->postJson('/api/v1/password/reset', [
            'password' => 'Replacement secure pass!',
            'password_confirmation' => 'Replacement secure pass!',
        ])->assertUnprocessable()->assertJsonPath('errors.password.0', 'reset_grant_invalid');

        session()->put('password_reset_grant', $grant);
        session()->save();
        $identity = app(UserIdentityService::class)->decrypt($user);
        $identity['auth_version']++;
        app(UserIdentityService::class)->replace($user, $identity);
        $this->postJson('/api/v1/password/reset', [
            'password' => 'Replacement secure pass!',
            'password_confirmation' => 'Replacement secure pass!',
        ])->assertUnprocessable()->assertJsonPath('errors.password.0', 'reset_grant_invalid');
    }

    public function test_reset_replaces_password_increments_auth_version_and_invalidates_old_sessions(): void
    {
        $user = $this->manualUser('reset@example.org');
        $this->endCurrentSession();
        $otp = $this->requestReset('reset@example.org');
        $verification = $this->postJson('/api/v1/password/verify-otp', [
            'email' => 'reset@example.org',
            'otp' => $otp,
        ])->assertOk();
        $this->carrySessionCookie($verification);

        $grant = session('password_reset_grant');
        $this->assertSame(session()->getId(), $grant['session_id']);
        $this->assertSame(
            app(UserIdentityService::class)->decrypt($user->fresh())['auth_version'],
            $grant['auth_version'],
        );
        $this->postJson('/api/v1/password/reset', [
            'password' => 'Replacement secure pass!',
            'password_confirmation' => 'Replacement secure pass!',
        ])->assertOk()->assertExactJson(['status' => 'password_reset']);

        $this->assertGuest('web');
        $identity = app(UserIdentityService::class)->decrypt($user->fresh());
        $this->assertSame(2, $identity['auth_version']);
        $this->assertTrue(Hash::check('Replacement secure pass!', $identity['password_hash']));
        $this->assertFalse(Hash::check('Long secure passphrase!', $identity['password_hash']));
        $this->assertNull(session('password_reset_grant'));

        Auth::guard('web')->login($user);
        session()->put('auth_version', 1);
        $this->getJson('/api/v1/me')->assertUnauthorized()->assertJsonPath('code', 'session_expired');

        $this->postJson('/api/v1/login', [
            'email' => 'reset@example.org',
            'password' => 'Replacement secure pass!',
        ])->assertOk()->assertJsonPath('status', 'authenticated');
    }

    private function manualUser(string $email): User
    {
        Mail::fake();
        $this->postJson('/api/v1/register', [
            'name' => 'Reset User',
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

        return User::query()
            ->where('email_lookup', app(BlindIndex::class)->identity('email', mb_strtolower($email)))
            ->sole();
    }

    private function requestReset(string $email): string
    {
        Mail::fake();
        $this->postJson('/api/v1/password/forgot', ['email' => $email])
            ->assertAccepted()
            ->assertExactJson(['status' => 'reset_if_eligible']);
        $otp = null;
        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$otp): bool {
            $otp = $mail->otp;

            return true;
        });

        return $otp;
    }

    private function endCurrentSession(): void
    {
        Auth::guard('web')->logout();
        session()->invalidate();
        session()->regenerateToken();
        Auth::forgetGuards();
    }

    private function carrySessionCookie(TestResponse $response): void
    {
        $cookie = $response->getCookie(config('session.cookie'));
        $this->assertNotNull($cookie);
        $this->withCookie($cookie->getName(), $cookie->getValue());
    }
}
