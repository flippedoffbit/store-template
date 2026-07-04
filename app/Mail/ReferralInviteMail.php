<?php

namespace App\Mail;

use App\Models\Referral;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReferralInviteMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Referral $referral) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->referral->referrer->name} thinks you'll like this store");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.marketing.referral-invite', with: [
            'signupUrl' => route('register', ['ref' => $this->referral->code]),
        ]);
    }
}
