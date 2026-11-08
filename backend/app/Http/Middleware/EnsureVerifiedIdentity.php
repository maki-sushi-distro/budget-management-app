<?php

namespace App\Http\Middleware;

use App\Security\UserIdentityService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsureVerifiedIdentity
{
    public function __construct(private UserIdentityService $identities) {}

    public function handle(Request $request, Closure $next): Response|JsonResponse
    {
        if (! $this->identities->decrypt($request->user())['email_verified']) {
            return response()->json([
                'message' => 'Email verification is required.',
                'code' => 'email_not_verified',
            ], 403);
        }

        return $next($request);
    }
}
