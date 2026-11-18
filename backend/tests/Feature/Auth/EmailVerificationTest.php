<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\EnsureVerifiedIdentity;
use App\Mail\EmailConfirmedMail;
use App\Mail\EmailVerificationOtpMail;
use App\Models\Category;
use App\Models\EmailVerificationOtp;
use App\Models\User;
use App\Security\PayloadCipher;
use App\Security\UserIdentityService;
use App\Security\UserKeyService;
use App\Services\Categories\DefaultCategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Testing\Fakes\MailFake;
use RuntimeException;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_verification_rejects_expired_otp(): void
    {
        [$user, $otp] = $this->register('expired@example.org');
        $row = EmailVerificationOtp::query()->whereBelongsTo($user)->sole();
        $dek = app(UserKeyService::class)->unwrap($user);
        $cipher = app(PayloadCipher::class);
        $fields = $cipher->decrypt($dek, 'email_verification_otp', $user->id, $user->id, $row->encrypted_payload, 1);
        $fields['expires_at'] = now()->subSecond()->toIso8601String();
        $row->update([
            'encrypted_payload' => $cipher->encrypt($dek, 'email_verification_otp', $user->id, $user->id, $fields),
        ]);

        $this->postJson('/api/v1/email/verify-otp', ['otp' => $otp])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('otp')
            ->assertJsonPath('errors.otp.0', 'otp_expired');

        $this->assertFalse(app(UserIdentityService::class)->decrypt($user->fresh())['email_verified']);
        Mail::assertNotSent(EmailConfirmedMail::class);
    }

    public function test_five_failures_exhaust_the_code_before_a_sixth_attempt(): void
    {
        [$user, $otp] = $this->register('attempts@example.org');
        $wrongOtp = $otp === '000000' ? '111111' : '000000';

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/v1/email/verify-otp', ['otp' => $wrongOtp])
                ->assertUnprocessable();
        }

        $this->postJson('/api/v1/email/verify-otp', ['otp' => $otp])
            ->assertUnprocessable()
            ->assertJsonPath('errors.otp.0', 'otp_attempts_exhausted');

        $this->assertFalse(app(UserIdentityService::class)->decrypt($user->fresh())['email_verified']);
    }

    public function test_successful_verification_seeds_sunday_ready_default_categories_once(): void
    {
        [$user, $otp] = $this->register('verified@example.org');

        $this->postJson('/api/v1/email/verify-otp', ['otp' => $otp])
            ->assertOk()
            ->assertExactJson(['status' => 'verified']);

        $this->assertTrue(app(UserIdentityService::class)->decrypt($user->fresh())['email_verified']);
        Mail::assertSent(EmailConfirmedMail::class, fn (EmailConfirmedMail $mail): bool => $mail->hasTo('verified@example.org'));
        $this->assertDatabaseMissing('email_verification_otps', ['user_id' => $user->id]);
        $this->assertDatabaseCount('categories', 6);

        $dek = app(UserKeyService::class)->unwrap($user);
        $cipher = app(PayloadCipher::class);
        $categories = Category::query()->whereBelongsTo($user)->get()
            ->map(fn (Category $category): array => $cipher->decrypt(
                $dek,
                'category',
                $category->id,
                $user->id,
                $category->encrypted_payload,
                $category->payload_version,
            ))
            ->keyBy('name');

        $this->assertSame('meal', $categories->get('Meals')['type']);
        $this->assertSame('general', $categories->get('Transportation')['type']);
        $this->assertSame([
            'Education', 'Meals', 'Other', 'Shopping', 'Subscriptions', 'Transportation',
        ], $categories->keys()->sort()->values()->all());

        app(DefaultCategoryService::class)->seed($user);
        $this->assertDatabaseCount('categories', 6);
    }

    public function test_confirmation_transport_failure_does_not_reverse_successful_verification(): void
    {
        [$user, $otp] = $this->register('delivery-failure@example.org');
        /** @var MailFake $currentFake */
        $currentFake = Mail::getFacadeRoot();
        Mail::swap(new class($currentFake->manager) extends MailFake
        {
            public function __construct(MailManager $manager)
            {
                parent::__construct($manager);
            }

            public function send($view, array $data = [], $callback = null)
            {
                throw new RuntimeException('Simulated transport failure.');
            }
        });

        $this->postJson('/api/v1/email/verify-otp', ['otp' => $otp])
            ->assertOk()
            ->assertExactJson(['status' => 'verified']);

        $this->assertTrue(app(UserIdentityService::class)->decrypt($user->fresh())['email_verified']);
        $this->assertDatabaseMissing('email_verification_otps', ['user_id' => $user->id]);
        $this->assertDatabaseCount('categories', 6);
    }

    public function test_unverified_user_cannot_enter_a_financial_route(): void
    {
        $this->register('restricted@example.org');
        Route::post('/api/v1/testing-financial', fn () => ['ok' => true])
            ->middleware(['auth:sanctum', EnsureVerifiedIdentity::class]);

        $this->postJson('/api/v1/testing-financial')
            ->assertForbidden()
            ->assertJsonPath('code', 'email_not_verified');
    }

    public function test_resend_enforces_sixty_second_cooldown_and_replaces_the_old_code(): void
    {
        [, $firstOtp] = $this->register('resend@example.org');

        $this->postJson('/api/v1/email/resend-otp')
            ->assertUnprocessable()
            ->assertJsonPath('errors.otp.0', 'otp_cooldown');
        Mail::assertSentCount(1);

        $this->travel(61)->seconds();
        $this->postJson('/api/v1/email/resend-otp')
            ->assertOk()
            ->assertExactJson(['status' => 'otp_sent']);

        $sentOtps = [];
        Mail::assertSent(EmailVerificationOtpMail::class, function (EmailVerificationOtpMail $mail) use (&$sentOtps): bool {
            $sentOtps[] = $mail->otp;

            return true;
        });

        $this->assertCount(2, $sentOtps);
        $this->assertNotSame($firstOtp, $sentOtps[1]);
        $this->postJson('/api/v1/email/verify-otp', ['otp' => $firstOtp])->assertUnprocessable();
    }

    /**
     * @return array{User, string}
     */
    private function register(string $email): array
    {
        Mail::fake();

        $this->postJson('/api/v1/register', [
            'name' => 'Test User',
            'email' => $email,
            'password' => 'Long secure passphrase!',
            'password_confirmation' => 'Long secure passphrase!',
        ])->assertCreated();

        $otp = null;
        Mail::assertSent(EmailVerificationOtpMail::class, function (EmailVerificationOtpMail $mail) use (&$otp): bool {
            $otp = $mail->otp;

            return true;
        });

        return [User::query()->where('email_lookup', '!=', '')->sole(), $otp];
    }
}
