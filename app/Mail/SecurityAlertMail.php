<?php

namespace App\Mail;

use App\Models\IpBlock;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SecurityAlertMail extends Mailable
{
    public function __construct(public IpBlock $block, public array $emails = []) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Security alert: repeated failed logins from '.$this->block->ip);
    }

    public function content(): Content
    {
        return new Content(text: 'emails.security-alert');
    }
}
