<?php

namespace App\Mail;

/** Kode untuk mengganti kata sandi (FR-U-05). */
class ResetCodeMail extends CodeMail
{
    protected function title(): string
    {
        return 'Kode atur ulang kata sandi YoPython';
    }

    protected function intro(): string
    {
        return 'Pakai kode ini untuk mengganti kata sandimu:';
    }

    protected function ignore(): string
    {
        return 'Kalau kamu tidak meminta ganti kata sandi, abaikan email ini. Kata sandimu tetap aman.';
    }
}
