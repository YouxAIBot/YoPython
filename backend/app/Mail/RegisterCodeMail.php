<?php

namespace App\Mail;

/** Kode untuk membuktikan email saat mendaftar (FR-U-04). */
class RegisterCodeMail extends CodeMail
{
    protected function title(): string
    {
        return 'Kode verifikasi YoPython';
    }

    protected function intro(): string
    {
        return 'Masukkan kode ini di aplikasi untuk menyelesaikan pendaftaranmu:';
    }

    protected function ignore(): string
    {
        return 'Kalau kamu tidak mendaftar di YoPython, abaikan email ini. Akun tidak akan dibuat tanpa kode ini.';
    }
}
