<?php

namespace App\Actions\Services;

use App\Enums\RequestStatus;
use App\Events\ServiceRequestStatusChanged;
use App\Models\ServiceRequest;

class UpdateRequestStatus
{
    public function handle(ServiceRequest $request, RequestStatus $status): void
    {
        if ($request->status === $status) {
            return;
        }

        $request->update(['status' => $status]);

        ServiceRequestStatusChanged::dispatch($request);
    }
}
