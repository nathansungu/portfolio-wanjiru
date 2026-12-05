<?php

namespace App\Mail;

use App\Models\Appointment;
use App\Support\IcsCalendar;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AppointmentCancellation extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Appointment $appointment,
        public bool $byOwner,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your appointment has been cancelled');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.appointment-cancelled');
    }

    /** @return list<Attachment> removes the event added from the confirmation's invite */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => IcsCalendar::forAppointment($this->appointment, cancelled: true), 'cancellation.ics')
                ->withMime('text/calendar; charset=UTF-8; method=CANCEL'),
        ];
    }
}
