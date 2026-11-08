<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Security\UserIdentityService;
use App\Services\Auth\SessionAuthenticationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SessionController extends Controller
{
    public function login(
        LoginRequest $request,
        SessionAuthenticationService $authentication,
        UserIdentityService $identities,
    ): JsonResponse {
        abort_unless($request->hasSession(), 419, 'A stateful browser session is required.');
        $user = $authentication->attempt(
            $request->validated('email'),
            $request->validated('password'),
            $request,
        );
        $verified = $identities->decrypt($user)['email_verified'];

        return response()->json([
            'status' => $verified ? 'authenticated' : 'verification_required',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Auth::forgetGuards();

        return response()->json(['status' => 'logged_out']);
    }

    public function me(Request $request): JsonResponse
    {
        return UserResource::make($request->user())->response()->setStatusCode(200);
    }
}
