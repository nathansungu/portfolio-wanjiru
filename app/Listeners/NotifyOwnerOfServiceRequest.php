<?php

namespace App\Listeners;

use App\Enums\UserRole;
use App\Events\ServiceRequestSubmitted;
use App\Mail\ServiceRequestReceived;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

class NotifyOwnerOfServiceRequest implements ShouldQueue
{
    public function handle(ServiceRequestSubmitted $event): void
    {
        $ownerEmail = User::where('role', UserRole::Owner)->value('email');

        if ($ownerEmail) {
            Mail::to($ownerEmail)->send(new ServiceRequestReceived($event->request));
        }
    }
}
