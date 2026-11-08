<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Security\BlindIndex;
use App\Security\UserIdentityService;
use App\Security\UserKeyService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final readonly class RegistrationService
{
    public function __construct(
        private BlindIndex $blindIndex,
        private EmailVerificationService $verification,
        private UserIdentityService $identities,
        private UserKeyService $keys,
    ) {}

    /**
     * @param  array{name: string, email: string, password: string}  $validated
     */
    public function register(array $validated): User
    {
        $emailLookup = $this->blindIndex->identity('email', $validated['email']);

        if (User::query()->where('email_lookup', $emailLookup)->exists()) {
            $this->unavailable();
        }

        try {
            return DB::transaction(function () use ($validated, $emailLookup): User {
                $user = User::query()->create([
                    'identity_payload' => base64_encode(random_bytes(64)),
                    'email_lookup' => $emailLookup,
                    'payload_version' => 1,
                ]);
                $this->keys->create($user);
                $now = now()->toIso8601String();
                $this->identities->replace($user, [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password_hash' => Hash::make($validated['password']),
                    'email_verified' => false,
                    'auth_version' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $this->verification->issue($user);

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            $this->unavailable();
        }
    }

    private function unavailable(): never
    {
        throw ValidationException::withMessages(['email' => ['registration_unavailable']]);
    }
}
