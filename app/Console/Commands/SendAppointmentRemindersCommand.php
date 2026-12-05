<?php

namespace App\Console\Commands;

use App\Actions\Booking\SendAppointmentReminders;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('appointments:send-reminders')]
#[Description('Send due 24-hour and 1-hour appointment reminders')]
class SendAppointmentRemindersCommand extends Command
{
    public function handle(SendAppointmentReminders $action): int
    {
        $this->info("Sent {$action->handle()} reminder(s).");

        return self::SUCCESS;
    }
}
