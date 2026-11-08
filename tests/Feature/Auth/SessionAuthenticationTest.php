<?php

namespace Tests\Feature\Auth;

use App\Mail\EmailVerificationOtpMail;
use App\Models\User;
use App\Security\UserIdentityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SessionAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_login_regenerates_session_and_sets_auth_version(): void
    {
        $user = $this->register('verified-login@example.com', verified: true);
        $this->endCurrentSession();
        $this->withSession(['before_login' => true]);
        $oldSessionId = session()->getId();

        $this->postJson('/api/v1/login', [
            'email' => 'VERIFIED-LOGIN@example.com',
            'password' => 'Long secure passphrase!',
        ])->assertOk()->assertExactJson(['status' => 'authenticated']);

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, session('auth_version'));
        $this->assertNotSame($oldSessionId, session()->getId());
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', 'verified-login@example.com')
            ->assertJsonMissingPath('data.identity_payload')
            ->assertJsonMissingPath('data.password_hash');
    }

    public function test_correct_unverified_credentials_restore_restricted_verification_session(): void
    {
        $user = $this->register('unverified-login@example.com');
        $this->endCurrentSession();

        $this->postJson('/api/v1/login', [
            'email' => 'unverified-login@example.com',
            'password' => 'Long secure passphrase!',
        ])->assertOk()->assertExactJson(['status' => 'verification_required']);

        $this->assertAuthenticatedAs($user);
        $this->getJson('/api/v1/me')->assertOk()
            ->assertJsonPath('data.email_verified', false);
    }

    public function test_wrong_credentials_google_only_and_broken_identity_return_one_generic_failure(): void
    {
        $user = $this->register('manual@example.com');
        $this->endCurrentSession();

        $unknown = $this->postJson('/api/v1/login', [
            'email' => 'missing@example.com',
            'password' => 'Long secure passphrase!',
        ]);
        $wrong = $this->postJson('/api/v1/login', [
            'email' => 'manual@example.com',
            'password' => 'Wrong secure passphrase!',
        ]);

        $identity = app(UserIdentityService::class)->decrypt($user);
        $identity['password_hash'] = null;
        app(UserIdentityService::class)->replace($user, $identity);
        $googleOnly = $this->postJson('/api/v1/login', [
            'email' => 'manual@example.com',
            'password' => 'Long secure passphrase!',
        ]);

        $identity['password_hash'] = 'not-used';
        app(UserIdentityService::class)->replace($user, $identity);
        $user->forceFill(['identity_payload' => 'tampered'])->save();
        $broken = $this->postJson('/api/v1/login', [
            'email' => 'manual@example.com',
            'password' => 'Long secure passphrase!',
        ]);

        foreach ([$unknown, $wrong, $googleOnly, $broken] as $response) {
            $response->assertUnprocessable()->assertJsonPath('errors.email.0', 'invalid_credentials');
            $this->assertSame($unknown->json(), $response->json());
        }
        $this->assertGuest();
    }

    public function test_logout_invalidates_session_and_regenerates_csrf_token(): void
    {
        $user = $this->register('logout@example.com', verified: true);
        $oldToken = session()->token();

        $this->postJson('/api/v1/logout')
            ->assertOk()
            ->assertExactJson(['status' => 'logged_out']);

        $this->assertGuest();
        $this->assertNotSame($oldToken, session()->token());
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    private function register(string $email, bool $verified = false): User
    {
        Mail::fake();
        $this->postJson('/api/v1/register', [
            'name' => 'Session User',
            'email' => $email,
            'password' => 'Long secure passphrase!',
            'password_confirmation' => 'Long secure passphrase!',
        ])->assertCreated();

        if ($verified) {
            $otp = null;
            Mail::assertSent(EmailVerificationOtpMail::class, function (EmailVerificationOtpMail $mail) use (&$otp): bool {
                $otp = $mail->otp;

                return true;
            });
            $this->postJson('/api/v1/email/verify-otp', ['otp' => $otp])->assertOk();
        }

        return User::query()->where('email_lookup', '!=', '')->sole();
    }

    private function endCurrentSession(): void
    {
        Auth::guard('web')->logout();
        session()->invalidate();
        session()->regenerateToken();
        Auth::forgetGuards();
    }
}
