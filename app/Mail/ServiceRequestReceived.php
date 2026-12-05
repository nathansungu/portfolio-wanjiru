<?php

namespace App\Mail;

use App\Models\ServiceRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ServiceRequestReceived extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public ServiceRequest $serviceRequest) {}

    public function envelope(): Envelope
    {
        $user = $this->serviceRequest->user;

        return new Envelope(
            replyTo: [new Address($user->email, $user->name)],
            subject: 'New service request: '.$this->serviceRequest->service_name,
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.service-request-received');
    }
}
