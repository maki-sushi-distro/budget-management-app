<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyEmailOtpRequest;
use App\Services\Auth\EmailVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    public function verify(VerifyEmailOtpRequest $request, EmailVerificationService $verification): JsonResponse
    {
        $verification->verify($request->user(), $request->validated('otp'));
        $request->session()->regenerate();

        return response()->json(['status' => 'verified']);
    }

    public function resend(Request $request, EmailVerificationService $verification): JsonResponse
    {
        $sent = $verification->resend($request->user());

        return response()->json(['status' => $sent ? 'otp_sent' : 'verified']);
    }
}
