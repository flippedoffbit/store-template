<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\Refund;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RefundProcessedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Order $order, public readonly Refund $refund) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Refund processed for order #{$this->order->number}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.orders.refund-processed');
    }
}
