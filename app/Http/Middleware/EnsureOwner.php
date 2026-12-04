<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwner
{
    /**
     * Only the site owner may continue. Guests are expected to be stopped by
     * the `auth` middleware before this runs.
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isOwner(), Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
