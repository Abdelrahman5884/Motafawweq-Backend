<?php

namespace App\Http\Middleware;

use App\Exceptions\AuthSecurityException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks users who have not confirmed their email address yet.
 */
class EnsureEmailIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            throw AuthSecurityException::emailNotVerified();
        }

        if (config('auth_security.require_email_verification', false) && ! $user->hasVerifiedEmail()) {
            throw AuthSecurityException::emailNotVerified();
        }

        return $next($request);
    }
}
