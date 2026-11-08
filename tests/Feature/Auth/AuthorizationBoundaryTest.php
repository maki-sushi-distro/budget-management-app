<?php

namespace Tests\Feature\Auth;

use App\Mail\EmailVerificationOtpMail;
use App\Models\User;
use App\Security\BlindIndex;
use App\Security\UserIdentityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthorizationBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_stale_auth_version_is_rejected(): void
    {
        $user = $this->verifiedUser('versioned@example.com');
        $identity = app(UserIdentityService::class)->decrypt($user);
        $identity['auth_version'] = 2;
        app(UserIdentityService::class)->replace($user, $identity);

        $this->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'session_expired');
        $this->assertGuest();
    }

    public function test_me_ignores_a_foreign_user_id_and_returns_only_the_session_owner(): void
    {
        $owner = $this->verifiedUser('owner@example.com');
        $foreign = $this->verifiedUser('foreign@example.com');

        $this->postJson('/api/v1/login', [
            'email' => 'owner@example.com',
            'password' => 'Long secure passphrase!',
        ])->assertOk();

        $this->getJson('/api/v1/me?user_id='.$foreign->id)
            ->assertOk()
            ->assertJsonPath('data.id', $owner->id)
            ->assertJsonMissing(['id' => $foreign->id]);
    }

    private function verifiedUser(string $email): User
    {
        Mail::fake();
        $this->postJson('/api/v1/register', [
            'name' => 'Boundary User',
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
            ->where('email_lookup', app(BlindIndex::class)->identity('email', $email))
            ->sole();
    }
}
