<?php

namespace App\Listeners;

use App\Events\AppointmentBooked;
use App\Mail\AppointmentConfirmed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

class SendAppointmentConfirmation implements ShouldQueue
{
    public function handle(AppointmentBooked $event): void
    {
        $appointment = $event->appointment;
        $setPasswordUrl = null;

        if ($event->accountCreated && $appointment->user) {
            $token = Password::broker()->createToken($appointment->user);
            $setPasswordUrl = route('password.reset', ['token' => $token, 'email' => $appointment->user->email]);
        }

        Mail::to($appointment->email)->send(new AppointmentConfirmed($appointment, $setPasswordUrl));
    }
}
