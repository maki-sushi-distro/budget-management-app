<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Security\BlindIndex;
use App\Security\UserIdentityService;
use App\Security\UserKeyService;
use App\Services\Categories\DefaultCategoryService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Two\User as GoogleUser;

final readonly class GoogleAuthenticationService
{
    public function __construct(
        private BlindIndex $blindIndex,
        private DefaultCategoryService $categories,
        private UserIdentityService $identities,
        private UserKeyService $keys,
    ) {}

    public function authenticate(GoogleUser $googleUser): User
    {
        $raw = $googleUser->getRaw();
        $subject = trim((string) $googleUser->getId());
        $email = mb_strtolower(trim((string) $googleUser->getEmail()));
        $name = trim((string) $googleUser->getName());

        if (($raw['email_verified'] ?? null) !== true || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['email' => ['google_email_unverified']]);
        }

        if ($subject === '' || mb_strlen($subject) > 255 || $name === '' || mb_strlen($name) > 100) {
            throw ValidationException::withMessages(['email' => ['google_identity_invalid']]);
        }

        $subjectLookup = $this->blindIndex->identity('google-subject', $subject);
        $emailLookup = $this->blindIndex->identity('email', $email);

        try {
            return DB::transaction(function () use ($subject, $subjectLookup, $email, $emailLookup, $name): User {
                $subjectUser = User::query()->where('google_subject_lookup', $subjectLookup)->first();

                if ($subjectUser !== null) {
                    $identity = $this->identities->decrypt($subjectUser);

                    if (($identity['google_subject'] ?? null) !== $subject) {
                        throw ValidationException::withMessages(['email' => ['google_auth_unavailable']]);
                    }

                    return $subjectUser;
                }

                $emailUser = User::query()->where('email_lookup', $emailLookup)->first();

                if ($emailUser !== null) {
                    $identity = $this->identities->decrypt($emailUser);

                    if ($identity['email_verified']) {
                        $identity['google_subject'] = $subject;
                        $identity['updated_at'] = now()->toIso8601String();
                        $this->identities->replace($emailUser, $identity);
                        $emailUser->forceFill(['google_subject_lookup' => $subjectLookup])->save();

                        return $emailUser;
                    }

                    $emailUser->delete();
                }

                return $this->createGoogleUser($subject, $subjectLookup, $email, $emailLookup, $name);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => ['google_auth_unavailable']]);
        }
    }

    private function createGoogleUser(
        string $subject,
        string $subjectLookup,
        string $email,
        string $emailLookup,
        string $name,
    ): User {
        $user = User::query()->create([
            'identity_payload' => base64_encode(random_bytes(64)),
            'email_lookup' => $emailLookup,
            'google_subject_lookup' => $subjectLookup,
            'payload_version' => 1,
        ]);
        $this->keys->create($user);
        $now = now()->toIso8601String();
        $this->identities->replace($user, [
            'name' => $name,
            'email' => $email,
            'password_hash' => null,
            'google_subject' => $subject,
            'email_verified' => true,
            'auth_version' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->categories->seed($user);

        return $user;
    }
}
