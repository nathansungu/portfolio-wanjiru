<?php

namespace App\Actions\Booking;

use App\DTOs\Booking\BookAppointmentData;
use App\DTOs\Booking\BookingResult;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class BookForClient
{
    public function __construct(private BookAppointment $book) {}

    /**
     * The owner books an appointment for an existing client (new clients are
     * added first with CreateClient) through the same BookAppointment a client
     * uses: same double-booking guard, confirmation email with .ics, reminders
     * and cancellation. Only the time rules are wider (isOpenForOwner).
     *
     * @throws ValidationException when the user is not a client or the time is taken
     */
    public function handle(BookAppointmentData $data, User $client, User $owner): BookingResult
    {
        if (! $client->isClient()) {
            throw ValidationException::withMessages(['user_id' => 'Appointments are for clients, not the owner account.']);
        }

        return $this->book->handle($data, authenticated: $client, recordedBy: $owner);
    }
}
