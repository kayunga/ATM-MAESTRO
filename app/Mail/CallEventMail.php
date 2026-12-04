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
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->eventTitle());
    }

    public function content(): Content
    {
        return new Content(
            text: 'emails.calls.notification',
            with: ['eventTitle' => $this->eventTitle()],
        );
    }

    private function eventTitle(): string
    {
        return match ($this->event) {
            'created' => 'New ATM call logged',
            'assigned' => 'ATM call assigned',
            'returned' => 'ATM call returned by engineer',
            'unassigned' => 'ATM call unassigned',
            'sla_reminder' => 'ATM call SLA reminder',
            default => 'ATM call update',
        };
    }
}
