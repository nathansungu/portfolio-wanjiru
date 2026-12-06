<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Newsletter\DeleteSubscriber;
use App\Actions\Newsletter\FixSubscriberEmail;
use App\Actions\Newsletter\InviteSubscriber;
use App\Actions\Newsletter\ResendConfirmation;
use App\Actions\Newsletter\Unsubscribe;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FixSubscriberEmailRequest;
use App\Http\Requests\Admin\InviteSubscriberRequest;
use App\Http\Requests\Admin\OwnerActionRequest;
use App\Models\Subscriber;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * The owner's controls on the Newsletter page's subscriber list. Consent stays
 * with the subscriber: nobody is (re)subscribed without clicking the emailed link.
 */
class SubscriberController extends Controller
{
    public function store(InviteSubscriberRequest $request, InviteSubscriber $action): RedirectResponse
    {
        $subscriber = $action->handle($request->email());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Confirmation email sent to {$subscriber->email}. They join once they click it."]);

        return back();
    }

    public function unsubscribe(OwnerActionRequest $request, Subscriber $subscriber, Unsubscribe $action): RedirectResponse
    {
        $action->handle($subscriber);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$subscriber->email} is unsubscribed."]);

        return back();
    }

    public function resendConfirmation(OwnerActionRequest $request, Subscriber $subscriber, ResendConfirmation $action): RedirectResponse
    {
        $sent = $action->handle($subscriber);

        Inertia::flash('toast', $sent
            ? ['type' => 'success', 'message' => "Confirmation email sent to {$subscriber->email}."]
            : ['type' => 'error', 'message' => $subscriber->isActive()
                ? 'This address is already subscribed.'
                : 'A confirmation email was already sent in the last 24 hours.']);

        return back();
    }

    public function fixEmail(FixSubscriberEmailRequest $request, Subscriber $subscriber, FixSubscriberEmail $action): RedirectResponse
    {
        $fresh = $action->handle($subscriber, $request->email());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Confirmation email sent to {$fresh->email}. The old address was removed."]);

        return back();
    }

    public function destroy(OwnerActionRequest $request, Subscriber $subscriber, DeleteSubscriber $action): RedirectResponse
    {
        $action->handle($subscriber);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$subscriber->email} was deleted."]);

        return back();
    }
}
