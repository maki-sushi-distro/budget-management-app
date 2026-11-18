<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use UnexpectedValueException;

final class SecurityConfigurationUnavailable extends UnexpectedValueException
{
    public function report(): bool
    {
        Log::error('Account encryption configuration unavailable.', ['reason' => $this->getMessage()]);

        return true;
    }

    public function render(): JsonResponse
    {
        return response()->json(['code' => 'account_configuration_unavailable'], 503);
    }
}
