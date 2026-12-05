<?php

namespace App\Actions\Booking;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Mail\AppointmentReminder;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class SendAppointmentReminders
{
    /**
     * Sends due 24-hour and 1-hour reminders to the client and the owner.
     * Safe to run repeatedly: each reminder is stamped once sent.
     *
     * @return int number of reminders sent
     */
    public function handle(): int
    {
        $ownerEmail = User::where('role', UserRole::Owner)->value('email');
        $now = now();
        $sent = 0;

        $confirmed = fn () => Appointment::query()
            ->where('status', AppointmentStatus::Confirmed)
            ->where('starts_at', '>', $now);

        // 24h reminder: inside the last 24h but not yet inside the final hour,
        // and only for bookings made at least 24h ahead (a same-day booking is
        // already fresh in the client's mind).
        $confirmed()
            ->whereNull('reminder_24h_sent_at')
            ->where('starts_at', '<=', $now->copy()->addDay())
            ->where('starts_at', '>', $now->copy()->addHour())
            ->get()
            ->each(function (Appointment $a) use ($ownerEmail, &$sent) {
                if ($a->created_at->gt($a->starts_at->copy()->subDay())) {
                    return;
                }

                $this->send($a, 24, $ownerEmail);
                $a->forceFill(['reminder_24h_sent_at' => now()])->save();
                $sent++;
            });

        $confirmed()
            ->whereNull('reminder_1h_sent_at')
            ->where('starts_at', '<=', $now->copy()->addHour())
            ->get()
            ->each(function (Appointment $a) use ($ownerEmail, &$sent) {
                $this->send($a, 1, $ownerEmail);
                $a->forceFill(['reminder_1h_sent_at' => now()])->save();
                $sent++;
            });

        return $sent;
    }

    private function send(Appointment $a, int $hours, ?string $ownerEmail): void
    {
        if ($a->wants_reminders) {
            Mail::to($a->email)->send(new AppointmentReminder($a, $hours, forOwner: false));
        }

        if ($ownerEmail) {
            Mail::to($ownerEmail)->send(new AppointmentReminder($a, $hours, forOwner: true));
        }
    }
}
