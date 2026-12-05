<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Deliberately not queued: the user is waiting on this email right now. */
class TwoFactorCodeMail extends Mailable
{
    public function __construct(public User $user, public string $code, public int $minutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your login code');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.two-factor-code');
    }
}
