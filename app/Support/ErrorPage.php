<?php

namespace App\Support;

use App\DTOs\SeoData;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Turns error responses into the themed `public/error` Inertia page, so a broken
 * link shows a proper page (inside the site layout) instead of Laravel's plain
 * page, which Inertia would otherwise open in a modal.
 *
 * - 404 and 403 are always themed.
 * - 500 and 503 are themed only when debug is off, so developers keep the stack trace.
 * - 419 (expired form) sends the visitor back with a toast instead of an error page.
 * - JSON requests, and anything that fails while rendering the page, keep the
 *   original response (resources/views/errors/*.blade.php are the static fallback).
 */
final class ErrorPage
{
    /** @var array<int, array{title: string, description: string}> */
    private const PAGES = [
        403 => ['title' => 'Not allowed', 'description' => 'You do not have access to this page.'],
        404 => ['title' => 'Page not found', 'description' => 'The page you are looking for does not exist or has moved.'],
        500 => ['title' => 'Something went wrong', 'description' => 'An unexpected error happened on our side.'],
        503 => ['title' => 'Back shortly', 'description' => 'The site is down for a short maintenance break.'],
    ];

    public static function respond(Response $response, Request $request): Response
    {
        $status = $response->getStatusCode();

        if ($request->expectsJson()) {
            return $response;
        }

        if ($status === 419) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'The page expired. Please try again.']);

            return back();
        }

        if (! isset(self::PAGES[$status]) || ($status >= 500 && config('app.debug'))) {
            return $response;
        }

        try {
            self::shareFallbacks();

            return Inertia::render('public/error', [
                'status' => $status,
                'seo' => (new SeoData(self::PAGES[$status]['title'], self::PAGES[$status]['description'], index: false))->toArray(),
            ])->toResponse($request)->setStatusCode($status);
        } catch (Throwable) {
            // e.g. the database or the built assets are what failed: use the static Blade page.
            return $response;
        }
    }

    /**
     * When the error happened before HandleInertiaRequests ran (e.g. in early
     * middleware), its shared props are missing; the layouts need these keys.
     */
    private static function shareFallbacks(): void
    {
        if (Inertia::getShared('auth') !== null) {
            return;
        }

        Inertia::share([
            'name' => config('app.name'),
            'auth' => ['user' => null],
            'contact' => null,
            'leadMagnet' => null,
            'cartCount' => 0,
        ]);
    }
}
