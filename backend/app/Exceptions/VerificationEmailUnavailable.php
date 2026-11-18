<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use RuntimeException;

final class VerificationEmailUnavailable extends RuntimeException
{
    public function report(): bool
    {
        Log::error('Verification email delivery unavailable. Check the configured mail transport.');

        return true;
    }

    public function render(): JsonResponse
    {
        return response()->json(['code' => 'verification_delivery_unavailable'], 503);
    }
}
