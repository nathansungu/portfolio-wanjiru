<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Services\CreateRequestForClient;
use App\Actions\Services\UpdateRequestStatus;
use App\DTOs\Services\ServiceOptionData;
use App\DTOs\Services\ServiceRequestData;
use App\DTOs\Shop\ClientOptionData;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRequestForClientRequest;
use App\Http\Requests\Admin\UpdateRequestStatusRequest;
use App\Models\Service;
use App\Models\ServiceRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ServiceRequestController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/requests/index', [
            'requests' => ServiceRequestData::collect(ServiceRequest::with('user')->latest()->get()),
            'statuses' => RequestStatus::options(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('admin/requests/create', [
            'clients' => ClientOptionData::allClients(),
            // ?client=ID preselects a client (from the Clients page).
            'selectedClientId' => $request->integer('client') ?: null,
            'services' => ServiceOptionData::collect(Service::orderByDesc('is_published')->orderBy('name')->get()),
            'statuses' => RequestStatus::options(),
        ]);
    }

    public function store(StoreRequestForClientRequest $request, CreateRequestForClient $action): RedirectResponse
    {
        $serviceRequest = $action->handle($request->toData(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Request opened for {$serviceRequest->user->name}. They have been emailed."]);

        return redirect()->route('admin.requests.index');
    }

    public function updateStatus(UpdateRequestStatusRequest $request, ServiceRequest $serviceRequest, UpdateRequestStatus $action): RedirectResponse
    {
        $action->handle($serviceRequest, $request->status());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Status updated.']);

        return back();
    }
}
