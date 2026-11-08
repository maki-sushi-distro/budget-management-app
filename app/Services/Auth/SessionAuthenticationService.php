<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Security\BlindIndex;
use App\Security\UserIdentityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Throwable;

final readonly class SessionAuthenticationService
{
    public function __construct(
        private BlindIndex $blindIndex,
        private UserIdentityService $identities,
    ) {}

    public function attempt(string $email, string $password, Request $request): User
    {
        try {
            $user = User::query()
                ->where('email_lookup', $this->blindIndex->identity('email', $email))
                ->first();

            if ($user === null) {
                $this->fail();
            }

            $identity = $this->identities->decrypt($user);

            if (! is_string($identity['password_hash']) || ! Hash::check($password, $identity['password_hash'])) {
                $this->fail();
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            $this->fail();
        }

        Auth::forgetGuards();
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('auth_version', $identity['auth_version']);

        return $user;
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['email' => ['invalid_credentials']]);
    }
}
