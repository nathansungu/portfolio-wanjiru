<?php

namespace App\Http\Requests\Public;

use App\DTOs\Booking\BookAppointmentData;
use App\Enums\AppointmentType;
use App\Enums\MeetingMode;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(AppointmentType::class)],
            'mode' => ['required', Rule::enum(MeetingMode::class)],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'name' => ['required', 'string', 'max:120'],
            // A logged-in user always books under their own account email.
            'email' => [$this->user() ? 'nullable' : 'required', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'wants_reminders' => ['boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['date', 'time'])) {
                    return;
                }

                if (! app(AvailabilityService::class)->isAvailable($this->startsAt())) {
                    $validator->errors()->add('time', 'That time is no longer available. Please choose another.');
                }
            },
        ];
    }

    public function toData(): BookAppointmentData
    {
        $data = $this->validated();

        return new BookAppointmentData(
            name: $data['name'],
            email: $this->user()?->email ?? $data['email'],
            phone: $data['phone'] ?? null,
            type: AppointmentType::from($data['type']),
            mode: MeetingMode::from($data['mode']),
            startsAt: $this->startsAt(),
            notes: $data['notes'] ?? null,
            wantsReminders: (bool) ($data['wants_reminders'] ?? false),
        );
    }

    private function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i', $this->input('date').' '.$this->input('time'));
    }
}
