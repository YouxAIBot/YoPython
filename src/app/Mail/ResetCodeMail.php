<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email berisi kode 6 angka untuk mengganti kata sandi. */
class ResetCodeMail extends Mailable
{
    public function __construct(public string $name, public string $code, public int $minutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Kode atur ulang kata sandi YoPython: {$this->code}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.reset-code', text: 'emails.reset-code-text');
    }
}
