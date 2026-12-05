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

class AppointmentConfirmed extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Appointment $appointment,
        public ?string $setPasswordUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your appointment is confirmed');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.appointment-confirmed');
    }

    /** @return list<Attachment> a calendar invite for Outlook / Apple Calendar */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => IcsCalendar::forAppointment($this->appointment), 'appointment.ics')
                ->withMime('text/calendar; charset=UTF-8; method=PUBLISH'),
        ];
    }
}
