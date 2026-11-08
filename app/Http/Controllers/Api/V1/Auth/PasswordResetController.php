<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyPasswordResetOtpRequest;
use App\Services\Auth\PasswordResetService;
use Illuminate\Http\JsonResponse;

class PasswordResetController extends Controller
{
    public function forgot(ForgotPasswordRequest $request, PasswordResetService $passwords): JsonResponse
    {
        $passwords->request($request->validated('email'));

        return response()->json(['status' => 'reset_if_eligible'], 202);
    }

    public function verify(VerifyPasswordResetOtpRequest $request, PasswordResetService $passwords): JsonResponse
    {
        abort_unless($request->hasSession(), 419, 'A stateful browser session is required.');
        $passwords->verify(
            $request->validated('email'),
            $request->validated('otp'),
            $request,
        );

        return response()->json(['status' => 'otp_verified']);
    }

    public function reset(ResetPasswordRequest $request, PasswordResetService $passwords): JsonResponse
    {
        abort_unless($request->hasSession(), 419, 'A stateful browser session is required.');
        $passwords->reset($request->validated('password'), $request);

        return response()->json(['status' => 'password_reset']);
    }
}
