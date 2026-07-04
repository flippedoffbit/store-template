<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $heading,
        public readonly Model $alertSubject,
        public readonly array $context,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "[Admin alert] {$this->heading}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin.alert');
    }
}
