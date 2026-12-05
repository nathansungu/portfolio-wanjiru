<?php

namespace App\Mail;

use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Sent once a subscriber confirms, when a free download is set up. */
class LeadMagnetMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Subscriber $subscriber, public string $title, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Your free download: {$this->title}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.lead-magnet');
    }
}
