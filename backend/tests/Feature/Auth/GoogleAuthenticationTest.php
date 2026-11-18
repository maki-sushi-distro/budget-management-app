<?php

namespace Tests\Feature\Auth;

use App\Mail\EmailVerificationOtpMail;
use App\Models\User;
use App\Security\BlindIndex;
use App\Security\UserIdentityService;
use App\Services\Auth\GoogleAuthenticationService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_verified_google_identity_creates_google_only_user_without_plain_provider_data(): void
    {
        $google = $this->googleUser('google-123', 'google.user@example.com', 'Google User');
        $google->token = 'secret-access-token';
        $google->refreshToken = 'secret-refresh-token';

        $user = app(GoogleAuthenticationService::class)->authenticate($google);
        $identity = app(UserIdentityService::class)->decrypt($user);

        $this->assertTrue($identity['email_verified']);
        $this->assertNull($identity['password_hash']);
        $this->assertSame('google-123', $identity['google_subject']);
        $this->assertDatabaseCount('categories', 6);
        $this->assertDatabaseHas('user_data_keys', ['user_id' => $user->id]);

        $rawDatabase = json_encode([
            DB::table('users')->get(),
            DB::table('user_data_keys')->get(),
            DB::table('categories')->get(),
        ], JSON_THROW_ON_ERROR);
        foreach (['google-123', 'google.user@example.com', 'Google User', 'secret-access-token', 'secret-refresh-token'] as $plain) {
            $this->assertStringNotContainsString($plain, $rawDatabase);
        }
    }

    public function test_verified_email_links_to_verified_manual_account_and_keeps_password(): void
    {
        $manual = $this->manualUser('linked@example.com', verified: true);

        $linked = app(GoogleAuthenticationService::class)->authenticate(
            $this->googleUser('linked-subject', 'LINKED@example.com', 'Provider Name'),
        );
        $identity = app(UserIdentityService::class)->decrypt($linked);

        $this->assertSame($manual->id, $linked->id);
        $this->assertTrue(Hash::check('Long secure passphrase!', $identity['password_hash']));
        $this->assertSame('linked-subject', $identity['google_subject']);
        $this->assertSame(
            app(BlindIndex::class)->identity('google-subject', 'linked-subject'),
            $linked->google_subject_lookup,
        );
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('categories', 6);
    }

    public function test_matching_unverified_manual_registration_is_deleted_and_recreated_google_only(): void
    {
        $pending = $this->manualUser('collision@example.com');
        $oldId = $pending->id;
        $oldWrappedDek = $pending->dataKey->wrapped_dek;
        $this->assertDatabaseHas('email_verification_otps', ['user_id' => $oldId]);

        $google = app(GoogleAuthenticationService::class)->authenticate(
            $this->googleUser('replacement-subject', 'collision@example.com', 'Safe Google User'),
        );
        $identity = app(UserIdentityService::class)->decrypt($google);

        $this->assertNotSame($oldId, $google->id);
        $this->assertDatabaseMissing('users', ['id' => $oldId]);
        $this->assertDatabaseMissing('user_data_keys', ['user_id' => $oldId]);
        $this->assertDatabaseMissing('email_verification_otps', ['user_id' => $oldId]);
        $this->assertNotSame($oldWrappedDek, $google->dataKey->wrapped_dek);
        $this->assertNull($identity['password_hash']);
        $this->assertTrue($identity['email_verified']);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('categories', 6);
    }

    public function test_google_callback_rejects_unverified_provider_email(): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn(
            GoogleUser::fake([
                'id' => 'unverified-subject',
                'email' => 'unverified@example.com',
                'email_verified' => false,
            ]),
        );
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->getJson('/auth/google/callback')
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'google_email_unverified');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_callback_rejects_invalid_oauth_state(): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andThrow(new InvalidStateException);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->getJson('/auth/google/callback')
            ->assertBadRequest()
            ->assertExactJson(['code' => 'oauth_state_invalid']);
    }

    public function test_google_account_collision_returns_a_safe_validation_error(): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($this->googleUser('collision', 'collision@example.test', 'QA Student'));
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
        DB::partialMock()->shouldReceive('transaction')->once()->andThrow(
            new UniqueConstraintViolationException('pgsql', 'private-query', [], new \PDOException('private-database-detail')),
        );

        $this->getJson('/auth/google/callback')->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'google_auth_unavailable')
            ->assertDontSee('private-query')->assertDontSee('private-database-detail');
        $this->assertGuest();
    }

    private function manualUser(string $email, bool $verified = false): User
    {
        Mail::fake();
        $this->postJson('/api/v1/register', [
            'name' => 'Manual User',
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

        return User::query()
            ->where('email_lookup', app(BlindIndex::class)->identity('email', mb_strtolower($email)))
            ->sole();
    }

    private function googleUser(string $id, string $email, string $name): GoogleUser
    {
        return GoogleUser::fake([
            'id' => $id,
            'email' => $email,
            'name' => $name,
            'email_verified' => true,
        ]);
    }
}
