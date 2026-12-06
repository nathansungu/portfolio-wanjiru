<?php

namespace App\Actions\Services;

use App\Enums\RequestStatus;
use App\Events\ServiceRequestSubmitted;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * The one way a service request is created, whether the client submits it
 * or the owner opens it on their behalf (CreateRequestForClient).
 */
class SubmitServiceRequest
{
    /**
     * @param  User|null  $recordedBy  the owner, when she opens it for the client
     *
     * @throws ValidationException when the service is unavailable or the client already has it open
     */
    public function handle(
        User $user,
        Service $service,
        ?string $notes,
        ?User $recordedBy = null,
        RequestStatus $status = RequestStatus::Submitted,
    ): ServiceRequest {
        $byOwner = $recordedBy !== null;
        // Client form errors show under the notes box; the owner form has a service picker.
        $field = $byOwner ? 'service_id' : 'notes';

        // Hidden services are private work the owner can still take on; clients cannot request them.
        if (! $byOwner && ! $service->is_published) {
            throw ValidationException::withMessages([$field => 'This service is not available right now.']);
        }

        $alreadyOpen = ServiceRequest::query()
            ->where('user_id', $user->id)
            ->where('service_id', $service->id)
            ->where('status', '!=', RequestStatus::Completed)
            ->exists();

        if ($alreadyOpen) {
            throw ValidationException::withMessages([$field => $byOwner
                ? 'This client already has an open request for this service.'
                : 'You already have an open request for this service.']);
        }

        $request = ServiceRequest::create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'service_name' => $service->name,
            'price_kes' => $service->price_kes,
            'notes' => filled($notes) ? trim($notes) : null,
            'status' => $status,
            'recorded_by' => $recordedBy?->id,
        ]);

        ServiceRequestSubmitted::dispatch($request);

        return $request;
    }
}
