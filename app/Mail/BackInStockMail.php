<?php

namespace App\Mail;

use App\Models\StockNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BackInStockMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly StockNotification $subscription) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Back in stock!');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.marketing.back-in-stock');
    }
}
