<?php

namespace App\Actions\Contact;

use App\DTOs\Contact\SendContactMessageData;
use App\Enums\UserRole;
use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class SendContactMessage
{
    public function handle(SendContactMessageData $data): ContactMessage
    {
        $message = ContactMessage::create([
            'name' => $data->name,
            'email' => $data->email,
            'message' => $data->message,
        ]);

        $ownerEmail = User::where('role', UserRole::Owner)->value('email');

        if ($ownerEmail) {
            Mail::to($ownerEmail)->send(new ContactMessageReceived($message));
        }

        return $message;
    }
}
