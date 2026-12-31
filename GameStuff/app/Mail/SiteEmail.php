<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;

/**
 * Every email of the site. A code comes with its expiry; the note then says what to do if the user did not ask for it.
 */
class SiteEmail extends Mailable
{
    public function __construct(
        string $subject,
        public string $heading,
        public ?string $username, // null when the reader may not be the user
        public array $lines,
        public ?string $code = null,
        public ?string $note = null,
    ) {
        $this->subject($subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.site', text: 'emails.site-text');
    }
}
