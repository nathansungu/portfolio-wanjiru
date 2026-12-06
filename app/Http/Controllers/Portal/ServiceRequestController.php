<?php

namespace App\Http\Controllers\Portal;

use App\Actions\Services\SubmitServiceRequest;
use App\DTOs\Services\ServiceRequestData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\RequestServiceRequest;
use App\Models\Service;
use App\Services\ServicePricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ServiceRequestController extends Controller
{
    public function store(RequestServiceRequest $request, Service $service, SubmitServiceRequest $action): RedirectResponse
    {
        $action->handle($request->user(), $service, $request->validated('notes'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Request sent. You can track it in your account.']);

        return redirect()->route('services.show', $service);
    }

    public function index(Request $request, ServicePricing $pricing): Response
    {
        return Inertia::render('portal/requests', [
            'requests' => ServiceRequestData::collect($request->user()->serviceRequests()->with('user')->latest()->get(), withPrice: $pricing->isPublic()),
        ]);
    }
}
