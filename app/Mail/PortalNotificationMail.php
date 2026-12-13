<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Email counterpart of a portal notification, sent directly and
 * synchronously (no queue worker required).
 *
 * One reusable mailable renders any of the event templates in
 * resources/views/emails (selected by NotificationService). It carries
 * only scalar values (title, body, URL, whitelisted detail labels), so
 * sending never attaches documents or private storage paths.
 *
 * NotificationService calls Mail::to(...)->send(...) immediately after
 * creating the portal notification and catches/logs any failure, so a
 * broken SMTP configuration can never roll back the workflow action.
 */
class PortalNotificationMail extends Mailable
{
    /**
     * @param  string  $template  Blade view name, e.g. "emails.final-selection"
     * @param  array<string, string>  $details  Human label => display value (already whitelisted)
     */
    public function __construct(
        public string $template,
        public string $title,
        public string $bodyText,
        public ?string $url,
        public array $details,
        public string $recipientName,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[' . config('mail.from.name', config('app.name', 'Scholarship Portal')) . '] ' . $this->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: $this->template,
            text: 'emails.text',
            with: [
                'title' => $this->title,
                'bodyText' => $this->bodyText,
                'url' => $this->url,
                'details' => $this->details,
                'recipientName' => $this->recipientName,
            ],
        );
    }
}
