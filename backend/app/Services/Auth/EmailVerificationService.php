<?php

namespace App\Services\Auth;

use App\Exceptions\VerificationEmailUnavailable;
use App\Mail\EmailConfirmedMail;
use App\Mail\EmailVerificationOtpMail;
use App\Models\EmailVerificationOtp;
use App\Models\User;
use App\Security\PayloadCipher;
use App\Security\UserIdentityService;
use App\Security\UserKeyService;
use App\Services\Categories\DefaultCategoryService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

final readonly class EmailVerificationService
{
    public function __construct(
        private DefaultCategoryService $categories,
        private PayloadCipher $cipher,
        private UserIdentityService $identities,
        private UserKeyService $keys,
    ) {}

    public function issue(User $user): void
    {
        $this->storeAndSend($user);
    }

    public function resend(User $user): bool
    {
        return DB::transaction(function () use ($user): bool {
            $row = $user->emailVerificationOtp()->lockForUpdate()->first();

            if ($this->identities->decrypt($user->fresh())['email_verified']) {
                return false;
            }

            if ($row !== null) {
                $fields = $this->decryptOtp($user, $row);
                $lastSentAt = CarbonImmutable::parse($fields['last_sent_at']);

                if ($lastSentAt->addSeconds(60)->isFuture()) {
                    throw ValidationException::withMessages(['otp' => ['otp_cooldown']]);
                }
            }

            $this->storeAndSend($user, $row);

            return true;
        });
    }

    public function verify(User $user, string $otp): void
    {
        $result = DB::transaction(function () use ($user, $otp): array|string {
            $row = EmailVerificationOtp::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($this->identities->decrypt($user->fresh())['email_verified']) {
                return ['status' => 'already_verified'];
            }

            if ($row === null) {
                return 'otp_unavailable';
            }

            $fields = $this->decryptOtp($user, $row);

            if (CarbonImmutable::parse($fields['expires_at'])->isPast()) {
                return 'otp_expired';
            }

            if ($fields['failed_attempts'] >= 5) {
                return 'otp_attempts_exhausted';
            }

            if (! Hash::check($otp, $fields['otp_hash'])) {
                $fields['failed_attempts']++;
                $this->replaceOtp($user, $row, $fields);

                return 'otp_invalid';
            }

            $identity = $this->identities->decrypt($user);
            $identity['email_verified'] = true;
            $identity['updated_at'] = now()->toIso8601String();
            $this->identities->replace($user, $identity);
            $this->categories->seed($user);
            $row->delete();

            return ['status' => 'verified', 'email' => $identity['email']];
        });

        if (! is_array($result)) {
            throw ValidationException::withMessages(['otp' => [$result]]);
        }

        if ($result['status'] === 'already_verified') {
            return;
        }

        try {
            Mail::to($result['email'])->send(new EmailConfirmedMail);
        } catch (Throwable) {
            // Verification is committed; confirmation delivery is non-critical and contains no secrets.
        }
    }

    private function storeAndSend(User $user, ?EmailVerificationOtp $existing = null): void
    {
        $identity = $this->identities->decrypt($user);
        $dek = $this->keys->unwrap($user);
        $previous = $existing === null ? null : $this->decryptOtp($user, $existing);

        do {
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while ($previous !== null && Hash::check($otp, $previous['otp_hash']));

        $now = now();
        $fields = [
            'otp_hash' => Hash::make($otp),
            'expires_at' => $now->copy()->addMinutes(10)->toIso8601String(),
            'failed_attempts' => 0,
            'last_sent_at' => $now->toIso8601String(),
        ];
        $encrypted = $this->cipher->encrypt(
            $dek,
            'email_verification_otp',
            $user->id,
            $user->id,
            $fields,
        );

        EmailVerificationOtp::query()->updateOrCreate(
            ['user_id' => $user->id],
            ['encrypted_payload' => $encrypted, 'payload_version' => 1],
        );

        try {
            Mail::to($identity['email'])->send(new EmailVerificationOtpMail($otp));
        } catch (TransportExceptionInterface) {
            // Transport exceptions can contain credentials; expose and log only a safe category.
            throw new VerificationEmailUnavailable;
        }
    }

    /**
     * @return array{otp_hash: string, expires_at: string, failed_attempts: int, last_sent_at: string}
     */
    private function decryptOtp(User $user, EmailVerificationOtp $row): array
    {
        /** @var array{otp_hash: string, expires_at: string, failed_attempts: int, last_sent_at: string} */
        return $this->cipher->decrypt(
            $this->keys->unwrap($user),
            'email_verification_otp',
            $user->id,
            $user->id,
            $row->encrypted_payload,
            $row->payload_version,
        );
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function replaceOtp(User $user, EmailVerificationOtp $row, array $fields): void
    {
        $row->update([
            'encrypted_payload' => $this->cipher->encrypt(
                $this->keys->unwrap($user),
                'email_verification_otp',
                $user->id,
                $user->id,
                $fields,
                $row->payload_version,
            ),
        ]);
    }
}
