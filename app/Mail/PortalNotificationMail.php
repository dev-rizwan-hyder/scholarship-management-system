<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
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

    /**
     * Sender name shown in inboxes. Framework defaults ("Laravel",
     * "Example") look like an unconfigured app to spam filters, so they
     * fall back to the portal's own name.
     */
    public static function senderName(): string
    {
        $name = trim((string) config('mail.from.name'));

        return ($name === '' || in_array(strtolower($name), ['laravel', 'example'], true)) ? 'Scholarship Portal' : $name;
    }

    public function envelope(): Envelope
    {
        // A plain, descriptive subject: bracketed "[App] ..." prefixes are a
        // common spam-filter signal for automated mail.
        return new Envelope(
            from: new Address((string) config('mail.from.address'), self::senderName()),
            subject: stripos($this->title, self::senderName()) !== false ? $this->title : $this->title . ' - ' . self::senderName(),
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
