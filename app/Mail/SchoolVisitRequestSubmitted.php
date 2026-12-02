<?php

namespace App\Mail;

use App\Models\SchoolVisitRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SchoolVisitRequestSubmitted extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public SchoolVisitRequest $visit)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'School visit request from '.$this->visit->parent_name,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.school-visit-request-submitted');
    }
}