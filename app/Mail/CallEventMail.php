<?php

namespace App\Mail;

use App\Models\Call;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CallEventMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Call $call,
        public string $event,
        public ?string $previousEngineer = null,
    ) {}

    public function envelope(): Envelope
    {
        $atmIdentifier = "{$this->call->atm->bank->name} - {$this->call->atm->terminal_id}";

        return new Envelope(
            subject: "{$this->event}: {$atmIdentifier}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.call-event',
        );
    }
}
