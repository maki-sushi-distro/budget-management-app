<?php

namespace App\Services\Auth;

use App\Mail\PasswordResetOtpMail;
use App\Models\PasswordResetOtp;
use App\Models\User;
use App\Security\BlindIndex;
use App\Security\PayloadCipher;
use App\Security\UserIdentityService;
use App\Security\UserKeyService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

final readonly class PasswordResetService
{
    private const GRANT_KEY = 'password_reset_grant';

    public function __construct(
        private BlindIndex $blindIndex,
        private PayloadCipher $cipher,
        private UserIdentityService $identities,
        private UserKeyService $keys,
    ) {}

    public function request(string $email): void
    {
        try {
            $user = $this->findUser($email);

            if ($user === null) {
                return;
            }

            $identity = $this->identities->decrypt($user);

            if (! is_string($identity['password_hash'])) {
                return;
            }

            $existing = $user->passwordResetOtp()->first();

            if ($existing !== null) {
                $previous = $this->decryptOtp($user, $existing);

                if (CarbonImmutable::parse($previous['last_sent_at'])->addSeconds(60)->isFuture()) {
                    return;
                }
            }

            $this->storeAndSend($user, $identity['email'], $existing);
        } catch (Throwable) {
            // The public response must not reveal account, auth method, or crypto state.
        }
    }

    public function verify(string $email, string $otp, Request $request): void
    {
        $result = DB::transaction(function () use ($email, $otp): array|string {
            $user = $this->findUser($email);

            if ($user === null) {
                return 'otp_invalid';
            }

            $row = PasswordResetOtp::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                return 'otp_invalid';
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

            if (! is_string($identity['password_hash'])) {
                return 'otp_invalid';
            }

            $row->delete();

            return ['user_id' => $user->id, 'auth_version' => $identity['auth_version']];
        });

        if (! is_array($result)) {
            throw ValidationException::withMessages(['otp' => [$result]]);
        }

        Auth::guard('web')->logout();
        Auth::forgetGuards();
        $request->session()->regenerate(true);
        $request->session()->put(self::GRANT_KEY, [
            'user_id' => $result['user_id'],
            'session_id' => $request->session()->getId(),
            'purpose' => 'password-reset',
            'auth_version' => $result['auth_version'],
            'expires_at' => now()->addMinutes(10)->toIso8601String(),
        ]);
    }

    public function reset(string $password, Request $request): void
    {
        $grant = $request->session()->get(self::GRANT_KEY);

        if (! is_array($grant)
            || ($grant['purpose'] ?? null) !== 'password-reset'
            || ($grant['session_id'] ?? null) !== $request->session()->getId()
            || ! is_string($grant['user_id'] ?? null)
            || ! is_int($grant['auth_version'] ?? null)
            || ! is_string($grant['expires_at'] ?? null)
            || CarbonImmutable::parse($grant['expires_at'])->isPast()) {
            $this->invalidGrant();
        }

        DB::transaction(function () use ($grant, $password): void {
            $user = User::query()->lockForUpdate()->find($grant['user_id']);

            if ($user === null) {
                $this->invalidGrant();
            }

            $identity = $this->identities->decrypt($user);

            if ($identity['auth_version'] !== $grant['auth_version']
                || ! is_string($identity['password_hash'])) {
                $this->invalidGrant();
            }

            $identity['password_hash'] = Hash::make($password);
            $identity['auth_version']++;
            $identity['updated_at'] = now()->toIso8601String();
            $this->identities->replace($user, $identity);
        });

        $request->session()->forget(self::GRANT_KEY);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Auth::forgetGuards();
    }

    private function findUser(string $email): ?User
    {
        return User::query()
            ->where('email_lookup', $this->blindIndex->identity('email', $email))
            ->first();
    }

    private function storeAndSend(User $user, string $email, ?PasswordResetOtp $existing): void
    {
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
        PasswordResetOtp::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'encrypted_payload' => $this->cipher->encrypt(
                    $this->keys->unwrap($user),
                    'password_reset_otp',
                    $user->id,
                    $user->id,
                    $fields,
                ),
                'payload_version' => 1,
            ],
        );
        Mail::to($email)->send(new PasswordResetOtpMail($otp));
    }

    /**
     * @return array{otp_hash: string, expires_at: string, failed_attempts: int, last_sent_at: string}
     */
    private function decryptOtp(User $user, PasswordResetOtp $row): array
    {
        /** @var array{otp_hash: string, expires_at: string, failed_attempts: int, last_sent_at: string} */
        return $this->cipher->decrypt(
            $this->keys->unwrap($user),
            'password_reset_otp',
            $user->id,
            $user->id,
            $row->encrypted_payload,
            $row->payload_version,
        );
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function replaceOtp(User $user, PasswordResetOtp $row, array $fields): void
    {
        $row->update(['encrypted_payload' => $this->cipher->encrypt(
            $this->keys->unwrap($user),
            'password_reset_otp',
            $user->id,
            $user->id,
            $fields,
            $row->payload_version,
        )]);
    }

    private function invalidGrant(): never
    {
        throw ValidationException::withMessages(['password' => ['reset_grant_invalid']]);
    }
}
