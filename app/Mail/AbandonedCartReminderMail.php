<?php

namespace App\Mail;

use App\Models\AbandonedCart;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\URL;

class AbandonedCartReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly AbandonedCart $abandonedCart) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Still thinking it over?');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.marketing.abandoned-cart-reminder', with: [
            'recoveryUrl' => URL::signedRoute('cart.recover', ['abandonedCart' => $this->abandonedCart]),
        ]);
    }
}
