<?php

namespace App\Mail;

use App\Models\ServiceRequest;
use App\Services\ServicePricing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Sent to the client when the owner opens a service request on their behalf. */
class ServiceRequestOpened extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public ServiceRequest $serviceRequest) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your request: '.$this->serviceRequest->service_name);
    }

    public function content(): Content
    {
        // The client only sees the fee while service prices are public.
        return new Content(markdown: 'mail.service-request-opened', with: [
            'showPrice' => app(ServicePricing::class)->isPublic(),
        ]);
    }
}
