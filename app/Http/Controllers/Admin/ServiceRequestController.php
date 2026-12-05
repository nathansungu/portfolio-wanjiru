<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Services\UpdateRequestStatus;
use App\DTOs\Services\ServiceRequestData;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateRequestStatusRequest;
use App\Models\ServiceRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ServiceRequestController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/requests/index', [
            'requests' => ServiceRequestData::collect(ServiceRequest::with('user')->latest()->get()),
            'statuses' => collect(RequestStatus::cases())->map(fn (RequestStatus $s) => [
                'value' => $s->value,
                'label' => $s->label(),
            ])->all(),
        ]);
    }

    public function updateStatus(UpdateRequestStatusRequest $request, ServiceRequest $serviceRequest, UpdateRequestStatus $action): RedirectResponse
    {
        $action->handle($serviceRequest, $request->status());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Status updated.']);

        return back();
    }
}
