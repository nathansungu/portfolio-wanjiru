<?php

namespace App\Actions\Booking;

use App\Actions\Clients\FindOrCreateClient;
use App\DTOs\Booking\BookAppointmentData;
use App\DTOs\Booking\BookingResult;
use App\Enums\AppointmentStatus;
use App\Events\AppointmentBooked;
use App\Models\Appointment;
use App\Models\User;
use App\Services\AvailabilityService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookAppointment
{
    public function __construct(
        private AvailabilityService $availability,
        private FindOrCreateClient $findOrCreateClient,
    ) {}

    /**
     * The one way an appointment is booked: by a visitor, a signed-in client,
     * or the owner on a client's behalf (BookForClient).
     *
     * @param  User|null  $authenticated  the logged-in client booking for themselves, if any
     * @param  User|null  $recordedBy  the owner, when she books for the client (wider time rules)
     *
     * @throws ValidationException when the slot is no longer bookable
     */
    public function handle(BookAppointmentData $data, ?User $authenticated = null, ?User $recordedBy = null): BookingResult
    {
        $taken = ValidationException::withMessages(['time' => 'That time is no longer available. Please choose another.']);

        $open = $recordedBy
            ? $this->availability->isOpenForOwner($data->startsAt)
            : $this->availability->isAvailable($data->startsAt);

        if (! $open) {
            throw $taken;
        }

        try {
            [$appointment, $accountCreated] = DB::transaction(function () use ($data, $authenticated, $recordedBy) {
                $client = $authenticated
                    ? null
                    : $this->findOrCreateClient->handle($data->name, $data->email);

                $user = $authenticated ?? $client->user;

                $appointment = Appointment::create([
                    'user_id' => $user->id,
                    'name' => $data->name,
                    'email' => $data->email,
                    'phone' => $data->phone,
                    'type' => $data->type,
                    'duration_minutes' => $data->type->durationMinutes(),
                    'mode' => $data->mode,
                    'starts_at' => $data->startsAt,
                    'notes' => $data->notes,
                    'status' => AppointmentStatus::Confirmed,
                    // The unique index on this column is the last line of defence against double-booking.
                    'active_slot' => $data->startsAt,
                    'wants_reminders' => $data->wantsReminders,
                    'recorded_by' => $recordedBy?->id,
                ]);

                return [$appointment, $client?->created ?? false];
            });
        } catch (UniqueConstraintViolationException) {
            throw $taken;
        }

        AppointmentBooked::dispatch($appointment, $accountCreated);

        return new BookingResult($appointment, $accountCreated);
    }
}
