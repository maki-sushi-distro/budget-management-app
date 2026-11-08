<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Security\UserIdentityService;
use App\Services\Auth\GoogleAuthenticationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class GoogleAuthenticationController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')
            ->scopes(['openid', 'email', 'profile'])
            ->redirect();
    }

    public function callback(
        Request $request,
        GoogleAuthenticationService $authentication,
        UserIdentityService $identities,
    ): RedirectResponse|JsonResponse {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return response()->json(['code' => 'oauth_state_invalid'], 400);
        }

        $user = $authentication->authenticate($googleUser);
        $identity = $identities->decrypt($user);

        Auth::forgetGuards();
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('auth_version', $identity['auth_version']);

        return redirect()->to(config('services.google.frontend_redirect'));
    }
}
