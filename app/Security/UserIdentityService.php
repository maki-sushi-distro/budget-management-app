<?php

namespace App\Security;

use App\Models\User;
use UnexpectedValueException;

final readonly class UserIdentityService
{
    public function __construct(
        private PayloadCipher $cipher,
        private UserKeyService $keys,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function decrypt(User $user): array
    {
        $identity = $this->cipher->decrypt(
            $this->keys->unwrap($user),
            'user_identity',
            $user->id,
            $user->id,
            $user->identity_payload,
            $user->payload_version,
        );

        if (! is_string($identity['name'] ?? null)
            || ! is_string($identity['email'] ?? null)
            || ! is_bool($identity['email_verified'] ?? null)
            || ! is_int($identity['auth_version'] ?? null)
            || ($identity['auth_version'] ?? 0) < 1
            || ! is_string($identity['created_at'] ?? null)
            || ! is_string($identity['updated_at'] ?? null)
            || ! array_key_exists('password_hash', $identity)
            || (! is_null($identity['password_hash']) && ! is_string($identity['password_hash']))) {
            throw new UnexpectedValueException('The encrypted user identity is invalid.');
        }

        return $identity;
    }

    /**
     * @param  array<string, mixed>  $identity
     */
    public function replace(User $user, array $identity): void
    {
        $user->forceFill([
            'identity_payload' => $this->cipher->encrypt(
                $this->keys->unwrap($user),
                'user_identity',
                $user->id,
                $user->id,
                $identity,
                $user->payload_version,
            ),
        ])->save();
    }
}
