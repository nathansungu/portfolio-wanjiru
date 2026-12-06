<?php

namespace App\Actions\Services;

use App\DTOs\Services\RequestForClientData;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CreateRequestForClient
{
    public function __construct(private SubmitServiceRequest $submit) {}

    /**
     * The owner opens a request for an existing client (new clients are added
     * first with CreateClient) through the same SubmitServiceRequest a client
     * uses, so every rule and email is shared.
     *
     * @throws ValidationException when the user is not a client or already has it open
     */
    public function handle(RequestForClientData $data, User $owner): ServiceRequest
    {
        $client = User::findOrFail($data->userId);

        if (! $client->isClient()) {
            throw ValidationException::withMessages(['user_id' => 'Requests are for clients, not the owner account.']);
        }

        return $this->submit->handle(
            user: $client,
            service: Service::findOrFail($data->serviceId),
            notes: $data->notes,
            recordedBy: $owner,
            status: $data->status,
        );
    }
}
