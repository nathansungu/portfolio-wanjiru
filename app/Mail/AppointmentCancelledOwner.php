<?php

namespace App\Mail;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AppointmentCancelledOwner extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Appointment $appointment) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->appointment->email, $this->appointment->name)],
            subject: 'Cancelled: '.$this->appointment->name.', '.$this->appointment->starts_at->format('D j M H:i'),
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.appointment-cancelled-owner');
    }
}
