<?php

namespace App\Actions\Services;

use App\Enums\RequestStatus;
use App\Events\ServiceRequestSubmitted;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class SubmitServiceRequest
{
    /**
     * @throws ValidationException when the service is unavailable or the client already has it open
     */
    public function handle(User $user, Service $service, ?string $notes): ServiceRequest
    {
        if (! $service->is_published) {
            throw ValidationException::withMessages(['notes' => 'This service is not available right now.']);
        }

        $alreadyOpen = ServiceRequest::query()
            ->where('user_id', $user->id)
            ->where('service_id', $service->id)
            ->where('status', '!=', RequestStatus::Completed)
            ->exists();

        if ($alreadyOpen) {
            throw ValidationException::withMessages(['notes' => 'You already have an open request for this service.']);
        }

        $request = ServiceRequest::create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'service_name' => $service->name,
            'price_kes' => $service->price_kes,
            'notes' => filled($notes) ? trim($notes) : null,
            'status' => RequestStatus::Submitted,
        ]);

        ServiceRequestSubmitted::dispatch($request);

        return $request;
    }
}
