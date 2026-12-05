<?php

namespace App\Http\Controllers\Public;

use App\Actions\Newsletter\ConfirmSubscription;
use App\Actions\Newsletter\Subscribe;
use App\Actions\Newsletter\Unsubscribe;
use App\DTOs\SeoData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\SubscribeRequest;
use App\Models\Subscriber;
use App\Services\LeadMagnet;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NewsletterController extends Controller
{
    public function subscribe(SubscribeRequest $request, Subscribe $action): RedirectResponse
    {
        $action->handle($request->toEmail());

        // Same answer whether or not the address was already on the list.
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Almost done: we emailed you a link. Click it to confirm your subscription.']);

        return back();
    }

    /** Signed, expiring link from the confirmation email. */
    public function accept(string $token, ConfirmSubscription $action, LeadMagnet $magnet): Response
    {
        $action->handle(Subscriber::where('token', $token)->firstOrFail());

        return Inertia::render('public/newsletter-confirmed', ['download' => $magnet->downloadUrl() ? ['title' => $magnet->title(), 'url' => $magnet->downloadUrl()] : null, 'seo' => (new SeoData('Subscription confirmed', 'You are subscribed.', index: false))->toArray()]);
    }

    /** Signed, expiring link from the confirmed page or the welcome email. */
    public function magnet(LeadMagnet $magnet): StreamedResponse
    {
        return $magnet->download();
    }

    /** A confirm page, so mail scanners that prefetch links cannot unsubscribe people. */
    public function confirm(string $token): Response
    {
        Subscriber::where('token', $token)->firstOrFail();

        return Inertia::render('public/newsletter-unsubscribe', ['token' => $token, 'done' => false, 'seo' => (new SeoData('Unsubscribe', 'Manage your newsletter subscription.', index: false))->toArray()]);
    }

    public function unsubscribe(string $token, Unsubscribe $action): Response
    {
        $action->handle(Subscriber::where('token', $token)->firstOrFail());

        return Inertia::render('public/newsletter-unsubscribe', ['token' => $token, 'done' => true, 'seo' => (new SeoData('Unsubscribe', 'Manage your newsletter subscription.', index: false))->toArray()]);
    }
}
