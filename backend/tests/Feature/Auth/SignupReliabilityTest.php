<?php

namespace Tests\Feature\Auth;

use App\Mail\EmailConfirmedMail;
use App\Mail\EmailVerificationOtpMail;
use App\Models\EmailVerificationOtp;
use App\Models\User;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request as HttpRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Testing\Fakes\MailFake;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class SignupReliabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_delivery_failure_returns_safe_retryable_error_and_rolls_back_account(): void
    {
        Mail::fake();
        $this->failMailTransport();

        $this->postJson('/api/v1/register', $this->fields())
            ->assertStatus(503)
            ->assertExactJson(['code' => 'verification_delivery_unavailable'])
            ->assertDontSee('private-transport-detail');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('user_data_keys', 0);
        $this->assertDatabaseCount('email_verification_otps', 0);
    }

    public function test_failed_resend_preserves_the_previously_delivered_otp_and_cooldown(): void
    {
        $otp = $this->register();
        $before = EmailVerificationOtp::query()->sole()->encrypted_payload;
        $this->travel(61)->seconds();
        $originalMail = Mail::getFacadeRoot();
        $this->failMailTransport();

        $this->postJson('/api/v1/email/resend-otp')
            ->assertStatus(503)
            ->assertExactJson(['code' => 'verification_delivery_unavailable']);
        $this->assertSame($before, EmailVerificationOtp::query()->sole()->encrypted_payload);

        Mail::swap($originalMail);
        $this->postJson('/api/v1/email/verify-otp', ['otp' => $otp])->assertOk();
    }

    public function test_repeated_verification_is_successful_without_duplicate_confirmation_or_categories(): void
    {
        $otp = $this->register();
        $this->postJson('/api/v1/email/verify-otp', ['otp' => $otp])->assertOk();
        $this->postJson('/api/v1/email/verify-otp', ['otp' => $otp])
            ->assertOk()->assertExactJson(['status' => 'verified']);

        $this->assertDatabaseCount('categories', 6);
        Mail::assertSent(EmailConfirmedMail::class, 1);
    }

    public function test_resend_for_an_already_verified_account_does_not_issue_another_code(): void
    {
        $otp = $this->register();
        $this->postJson('/api/v1/email/verify-otp', ['otp' => $otp])->assertOk();
        $this->postJson('/api/v1/email/resend-otp')
            ->assertOk()->assertExactJson(['status' => 'verified']);

        $this->assertDatabaseCount('email_verification_otps', 0);
        Mail::assertSent(EmailVerificationOtpMail::class, 1);
    }

    public function test_stale_session_cannot_resend_verification_codes(): void
    {
        $this->register();
        $this->travel(61)->seconds();
        $this->withSession(['auth_version' => 0]);
        $this->postJson('/api/v1/email/resend-otp')->assertUnauthorized();
        Mail::assertSent(EmailVerificationOtpMail::class, 1);
    }

    public function test_browser_google_cancellation_returns_to_signup_without_contacting_provider(): void
    {
        config(['services.google.frontend_redirect' => 'https://planner.example/dashboard']);
        Socialite::shouldReceive('driver')->never();
        $this->get('/auth/google/callback?error=access_denied')
            ->assertRedirect('https://planner.example/signup?oauth_error=cancelled');
        $this->assertGuest();
    }

    public function test_browser_invalid_google_state_returns_to_signup_without_authenticating(): void
    {
        config(['services.google.frontend_redirect' => 'https://planner.example/dashboard']);
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andThrow(new InvalidStateException);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
        $this->get('/auth/google/callback')
            ->assertRedirect('https://planner.example/signup?oauth_error=state');
        $this->assertGuest();
    }

    public function test_google_provider_connection_failure_has_a_safe_json_error(): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andThrow(new ConnectException(
            'private-provider-detail', new HttpRequest('POST', 'https://provider.example/token'),
        ));
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
        $this->getJson('/auth/google/callback')
            ->assertStatus(503)
            ->assertExactJson(['code' => 'google_provider_unavailable'])
            ->assertDontSee('private-provider-detail');
        $this->assertGuest();
    }

    public function test_browser_unverified_google_identity_returns_to_signup(): void
    {
        config(['services.google.frontend_redirect' => 'https://planner.example/dashboard']);
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn(GoogleUser::fake([
            'id' => 'unverified', 'name' => 'Example', 'email' => 'example@example.org', 'email_verified' => false,
        ]));
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
        $this->get('/auth/google/callback')
            ->assertRedirect('https://planner.example/signup?oauth_error=identity');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_successful_google_callback_establishes_the_session_used_by_me(): void
    {
        config(['services.google.frontend_redirect' => 'https://planner.example/dashboard']);
        $this->withSession(['before_oauth' => true]);
        $before = session()->getId();
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn(GoogleUser::fake([
            'id' => 'safe-subject', 'name' => 'Example Student', 'email' => 'example@example.org', 'email_verified' => true,
        ]));
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->get('/auth/google/callback')->assertRedirect('https://planner.example/dashboard');
        $this->assertAuthenticatedAs(User::query()->sole());
        $this->assertNotSame($before, session()->getId());
        $this->assertSame(1, session('auth_version'));
        $this->getJson('/api/v1/me')->assertOk()
            ->assertJsonPath('data.email', 'example@example.org')
            ->assertJsonPath('data.email_verified', true);
    }

    private function fields(): array
    {
        return ['name' => 'Example Student', 'email' => 'signup@example.org',
            'password' => 'A long safe passphrase!', 'password_confirmation' => 'A long safe passphrase!'];
    }

    private function register(): string
    {
        Mail::fake();
        $this->postJson('/api/v1/register', $this->fields())->assertCreated();
        $otp = '';
        Mail::assertSent(EmailVerificationOtpMail::class, function (EmailVerificationOtpMail $mail) use (&$otp): bool {
            $otp = $mail->otp;

            return true;
        });

        return $otp;
    }

    private function failMailTransport(): void
    {
        $manager = Mail::getFacadeRoot()->manager;
        Mail::swap(new class($manager) extends MailFake
        {
            public function __construct(MailManager $manager)
            {
                parent::__construct($manager);
            }

            public function send($view, array $data = [], $callback = null)
            {
                throw new TransportException('private-transport-detail');
            }
        });
    }
}
