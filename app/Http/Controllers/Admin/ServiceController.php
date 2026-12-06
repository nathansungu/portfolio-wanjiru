<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Services\DeleteService;
use App\Actions\Services\SaveService;
use App\Actions\Services\SetServicePricesVisibility;
use App\Actions\Services\SetServicePublished;
use App\DTOs\Services\ServiceData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OwnerActionRequest;
use App\Http\Requests\Admin\SaveServiceDetailsRequest;
use App\Http\Requests\Admin\SetServicePricesVisibilityRequest;
use App\Models\Service;
use App\Services\ServicePricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    public function index(ServicePricing $pricing): Response
    {
        return Inertia::render('admin/services/index', [
            'services' => ServiceData::collect(Service::ordered()->get()),
            'pricesPublic' => $pricing->isPublic(),
        ]);
    }

    public function pricesVisibility(SetServicePricesVisibilityRequest $request, SetServicePricesVisibility $action): RedirectResponse
    {
        $action->handle($request->isPublic());

        Inertia::flash('toast', ['type' => 'success', 'message' => $request->isPublic()
            ? 'Prices are now shown on the site.'
            : 'Prices are now hidden from visitors and clients.']);

        return back();
    }

    public function create(): Response
    {
        return Inertia::render('admin/services/form', ['service' => null]);
    }

    public function store(SaveServiceDetailsRequest $request, SaveService $action): RedirectResponse
    {
        $action->handle($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Service added.']);

        return redirect()->route('admin.services.index');
    }

    public function edit(Service $service): Response
    {
        return Inertia::render('admin/services/form', ['service' => ServiceData::fromModel($service)]);
    }

    public function update(SaveServiceDetailsRequest $request, Service $service, SaveService $action): RedirectResponse
    {
        $action->handle($request->toData(), $service);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Service saved.']);

        return redirect()->route('admin.services.index');
    }

    public function publish(Request $request, Service $service, SetServicePublished $action): RedirectResponse
    {
        abort_unless($request->user()->isOwner(), 403);

        $action->handle($service, $request->boolean('published'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Saved.']);

        return back();
    }

    public function destroy(OwnerActionRequest $request, Service $service, DeleteService $action): RedirectResponse
    {
        $action->handle($service);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Service deleted.']);

        return back();
    }
}
