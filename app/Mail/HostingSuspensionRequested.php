<?php

namespace App\\Mail;

use App\\Models\\SupportTicket;
use Illuminate\\Bus\\Queueable;
use Illuminate\\Mail\\Mailable;
use Illuminate\\Mail\\Mailables\\Content;
use Illuminate\\Mail\\Mailables\\Envelope;
use Illuminate\\Queue\\SerializesModels;

class HostingSuspensionRequested extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public SupportTicket $ticket,
        public bool $adminCopy = false,
    ) {}

    public function envelope(): Envelope
    {
        $domain = $this->ticket->hosting?->domain ?: 'hosting account';

        return new Envelope(
            subject: $this->adminCopy
                ? 'New Hosting Suspension Request – ' . $domain
                : 'Suspension Request Received – ' . $domain,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.hosting-suspension-request',
        );
    }
}
