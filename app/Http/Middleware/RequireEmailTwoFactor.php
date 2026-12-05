<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every signed-in user must pass an emailed one-time code once per session.
 * Users who enabled authenticator-app 2FA already passed Fortify's challenge
 * at login, so they are not asked twice.
 */
class RequireEmailTwoFactor
{
    public const SESSION_KEY = 'two_factor_email_passed';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! config('auth.email_two_factor') || ! $user || $user->two_factor_confirmed_at) {
            return $next($request);
        }

        if ($request->session()->get(self::SESSION_KEY) === $user->id) {
            return $next($request);
        }

        if ($request->isMethod('GET') && ! $request->expectsJson()) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return redirect()->route('two-factor.email.show');
    }
}
