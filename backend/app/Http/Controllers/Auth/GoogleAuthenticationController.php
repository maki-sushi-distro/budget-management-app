<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Security\UserIdentityService;
use App\Services\Auth\GoogleAuthenticationService;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class GoogleAuthenticationController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')
            ->scopes(['openid', 'email', 'profile'])
            ->redirect()
            ->header('Cache-Control', 'no-store, private');
    }

    public function callback(
        Request $request,
        GoogleAuthenticationService $authentication,
        UserIdentityService $identities,
    ): RedirectResponse|JsonResponse {
        if ($request->has('error')) {
            return $this->failure($request, 'cancelled', 'oauth_cancelled', 400);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
            $user = $authentication->authenticate($googleUser);
        } catch (InvalidStateException) {
            return $this->failure($request, 'state', 'oauth_state_invalid', 400);
        } catch (GuzzleException) {
            Log::warning('Google authentication provider unavailable.');

            return $this->failure($request, 'provider', 'google_provider_unavailable', 503);
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            return $this->failure($request, 'identity', 'google_identity_invalid', 422);
        }

        $identity = $identities->decrypt($user);

        Auth::forgetGuards();
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('auth_version', $identity['auth_version']);

        return redirect()->to(config('services.google.frontend_redirect'))->header('Cache-Control', 'no-store, private');
    }

    private function failure(Request $request, string $reason, string $code, int $status): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['code' => $code], $status)->header('Cache-Control', 'no-store, private');
        }

        $base = preg_replace('~/dashboard/?$~', '', rtrim(config('services.google.frontend_redirect'), '/'));

        return redirect()->to($base.'/signup?'.http_build_query(['oauth_error' => $reason]))->header('Cache-Control', 'no-store, private');
    }
}
