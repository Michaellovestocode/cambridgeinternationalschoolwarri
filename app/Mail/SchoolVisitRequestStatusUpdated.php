<?php

namespace App\Mail;

use App\Models\SchoolVisitRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SchoolVisitRequestStatusUpdated extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public SchoolVisitRequest $visit)
    {
    }

    public function envelope(): Envelope
    {
        $subject = $this->visit->status === SchoolVisitRequest::STATUS_CONFIRMED
            ? 'Your school visit is confirmed'
            : 'A new time has been suggested for your school visit';

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.school-visit-request-status-updated');
    }
}