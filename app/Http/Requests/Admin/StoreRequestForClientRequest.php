<?php

namespace App\Http\Requests\Admin;

use App\DTOs\Services\RequestForClientData;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The owner opening a service request for an existing client. */
class StoreRequestForClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Always an existing client: new ones are added first ("Add new user").
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', UserRole::Client->value)->whereNull('deleted_at')],
            // Unpublished services are allowed here (private work); deleted ones are not.
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->whereNull('deleted_at')],
            'status' => ['required', Rule::enum(RequestStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'Choose a client.',
            'user_id.exists' => 'Choose a client from the list.',
            'service_id.required' => 'Choose a service.',
            'service_id.exists' => 'That service no longer exists.',
        ];
    }

    public function toData(): RequestForClientData
    {
        $d = $this->validated();

        return new RequestForClientData(
            userId: (int) $d['user_id'],
            serviceId: (int) $d['service_id'],
            status: RequestStatus::from($d['status']),
            notes: filled($d['notes'] ?? null) ? trim($d['notes']) : null,
        );
    }
}
