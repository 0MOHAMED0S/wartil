<?php

namespace App\Mail;

use App\Models\Supervisor;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SupervisorInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public Supervisor $supervisor;

    public string $activationUrl;

    public string $expiresAtFormatted;

    public function __construct(Supervisor $supervisor, string $activationUrl, string $expiresAtFormatted)
    {
        $this->supervisor = $supervisor;
        $this->activationUrl = $activationUrl;
        $this->expiresAtFormatted = $expiresAtFormatted;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'دعوة تفعيل حساب مشرف في لوحة تحكم ورتل',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.supervisor_invitation',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}

