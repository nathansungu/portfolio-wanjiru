<?php

namespace App\Http\Middleware;

use App\DTOs\SeoData;
use App\Services\CartService;
use App\Services\LeadMagnet;
use App\Services\PublicContact;
use App\Support\OwnerBadges;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            // Owner's phone as the public phone/WhatsApp (null until set: the UI falls back to lib/site.ts).
            'contact' => fn () => app(PublicContact::class)->get(),
            // Title of the free download for subscribers, or null (hidden).
            'leadMagnet' => fn () => app(LeadMagnet::class)->title(),
            // Pages override this with their own `seo` prop.
            'seo' => fn () => SeoData::fallback()->toArray(),
            'auth' => [
                'user' => $request->user()?->only(['id', 'name', 'email', 'phone', 'email_verified_at', 'role', 'created_at', 'updated_at']),
            ],
            // Sidebar badges for the owner's "Work" links; null for everyone else.
            'ownerBadges' => fn () => $request->user()?->isOwner() ? OwnerBadges::counts() : null,
            // Lazy: only evaluated when a page reads it.
            'cartCount' => fn () => app(CartService::class)->count($request->user()),
        ];
    }
}
