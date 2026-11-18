<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmailConfirmedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your Budget Planner email is confirmed');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.email-confirmed-html',
            text: 'mail.email-confirmed',
        );
    }
}
