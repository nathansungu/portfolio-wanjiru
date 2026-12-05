<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Services\DeleteService;
use App\Actions\Services\SaveService;
use App\Actions\Services\SetServicePublished;
use App\DTOs\Services\ServiceData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OwnerActionRequest;
use App\Http\Requests\Admin\SaveServiceDetailsRequest;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/services/index', [
            'services' => ServiceData::collect(Service::ordered()->get()),
        ]);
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
