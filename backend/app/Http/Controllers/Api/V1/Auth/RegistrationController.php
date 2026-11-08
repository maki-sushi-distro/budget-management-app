<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\Auth\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class RegistrationController extends Controller
{
    public function __invoke(RegisterRequest $request, RegistrationService $registration): JsonResponse
    {
        abort_unless($request->hasSession(), 419, 'A stateful browser session is required.');

        /** @var array{name: string, email: string, password: string} $validated */
        $validated = $request->safe()->only(['name', 'email', 'password']);
        $user = $registration->register($validated);

        Auth::forgetGuards();
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('auth_version', 1);

        return response()->json(['status' => 'verification_required'], 201);
    }
}
