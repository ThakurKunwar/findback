<?php

declare(strict_types=1);

namespace App\Mail;

use App\Domain\Support\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SupportTicketMail extends Mailable implements ShouldQueue // 👈 ShouldQueue is the magic here
{
    use Queueable, SerializesModels;

    public function __construct(public SupportTicket $ticket) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "New Support Ticket #{$this->ticket->id}",
            replyTo: [$this->ticket->email],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.support-ticket',
        );
    }
}
