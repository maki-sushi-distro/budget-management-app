<?php

namespace App\Http\Middleware;

use App\Security\UserIdentityService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsureAuthVersion
{
    public function __construct(private UserIdentityService $identities) {}

    public function handle(Request $request, Closure $next): Response|JsonResponse
    {
        $identity = $this->identities->decrypt($request->user()->fresh());

        if ($request->session()->get('auth_version') !== $identity['auth_version']) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            Auth::forgetGuards();

            return response()->json([
                'message' => 'The session is no longer valid.',
                'code' => 'session_expired',
            ], 401);
        }

        return $next($request);
    }
}
