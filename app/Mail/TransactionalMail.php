<?php

namespace App\Mail;

use App\Enums\TransactionalMailType;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class TransactionalMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param array<string, scalar|null> $payload */
    public function __construct(public TransactionalMailType $type, public string $recipientName, public array $payload) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->type->subject());
    }

    public function content(): Content
    {
        return new Content(markdown: $this->type->template(), text: 'mail.text.transactional');
    }
}
