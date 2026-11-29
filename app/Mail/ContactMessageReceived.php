<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactMessageReceived extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly ContactMessage $contactMessage)
    {
        //
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New portfolio message: '.$this->contactMessage->subject,
            replyTo: $this->contactMessage->email,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.contact-message-received',
            with: [
                'senderName' => $this->contactMessage->name,
                'senderEmail' => $this->contactMessage->email,
                'messageSubject' => $this->contactMessage->subject,
                'messageBody' => $this->contactMessage->message,
                'receivedAt' => $this->contactMessage->created_at?->format('Y-m-d H:i').' UTC',
            ],
        );
    }
}
