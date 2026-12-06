<?php

namespace App\Mail;

use App\Models\Campaign;
use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class CampaignMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** A null subscriber is the owner's test copy: "[Test]" subject, no working unsubscribe link. */
    public function __construct(public Campaign $campaign, public ?Subscriber $subscriber = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->subscriber ? '' : '[Test] ').$this->campaign->subject);
    }

    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<'.$this->unsubscribeUrl().'>']);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.campaign', with: ['unsubscribeUrl' => $this->unsubscribeUrl()]);
    }

    private function unsubscribeUrl(): string
    {
        return $this->subscriber ? route('newsletter.unsubscribe', $this->subscriber->token) : route('home');
    }
}
