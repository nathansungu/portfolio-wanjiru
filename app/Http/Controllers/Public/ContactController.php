<?php

namespace App\Http\Controllers\Public;

use App\Actions\Contact\SendContactMessage;
use App\DTOs\SeoData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreContactMessageRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('public/contact', ['seo' => (new SeoData('Contact', 'Call, email or WhatsApp Wanjiru Kamau, CPA(K), or send a message. Based in Nairobi, serving clients across Kenya.'))->toArray()]);
    }

    public function store(StoreContactMessageRequest $request, SendContactMessage $action): RedirectResponse
    {
        $action->handle($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Message sent. I reply within one working day.']);

        return back();
    }
}
