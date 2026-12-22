<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email berisi kode 6 angka. Isi untuk tiap keperluan ditulis di turunannya, tampilannya satu (DRY). */
abstract class CodeMail extends Mailable
{
    public function __construct(public string $name, public string $code, public int $minutes) {}

    abstract protected function title(): string;

    /** Kalimat sebelum kode. */
    abstract protected function intro(): string;

    /** Kalimat untuk penerima yang tidak merasa meminta kode. */
    abstract protected function ignore(): string;

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->title()}: {$this->code}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.reset-code', text: 'emails.reset-code-text',
            with: ['intro' => $this->intro(), 'ignore' => $this->ignore()]);
    }
}
