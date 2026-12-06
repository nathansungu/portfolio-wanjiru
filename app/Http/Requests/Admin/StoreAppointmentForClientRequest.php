<?php

namespace App\Http\Requests\Admin;

use App\DTOs\Booking\BookAppointmentData;
use App\Enums\AppointmentType;
use App\Enums\MeetingMode;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** The owner booking an appointment for an existing client. */
class StoreAppointmentForClientRequest extends FormRequest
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
            'phone' => ['nullable', 'string', 'max:30'],
            'type' => ['required', Rule::enum(AppointmentType::class)],
            'mode' => ['required', Rule::enum(MeetingMode::class)],
            'date' => ['required', 'date_format:Y-m-d'],
            // Whole hours only, like the public booking grid (the double-booking guard is per start time).
            'time' => ['required', 'date_format:H:i', 'regex:/^\d{2}:00$/'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'wants_reminders' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'Choose a client.',
            'user_id.exists' => 'Choose a client from the list.',
            'time.regex' => 'Appointments start on the hour.',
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

                $startsAt = $this->startsAt();

                if (! $startsAt->isFuture()) {
                    $validator->errors()->add('time', 'Choose a time later than now.');
                } elseif ($startsAt > CarbonImmutable::today()->addYear()->endOfDay()) {
                    $validator->errors()->add('date', 'Choose a date within the next year.');
                } elseif (! app(AvailabilityService::class)->isOpenForOwner($startsAt)) {
                    $validator->errors()->add('time', 'Another appointment is already booked at that time.');
                }
            },
        ];
    }

    public function client(): User
    {
        return User::findOrFail((int) $this->validated('user_id'));
    }

    public function toData(): BookAppointmentData
    {
        $d = $this->validated();
        $client = $this->client();

        return new BookAppointmentData(
            name: $client->name,
            email: $client->email,
            phone: filled($d['phone'] ?? null) ? trim($d['phone']) : null,
            type: AppointmentType::from($d['type']),
            mode: MeetingMode::from($d['mode']),
            startsAt: $this->startsAt(),
            notes: filled($d['notes'] ?? null) ? trim($d['notes']) : null,
            wantsReminders: (bool) ($d['wants_reminders'] ?? false),
        );
    }

    private function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i', $this->input('date').' '.$this->input('time'));
    }
}
