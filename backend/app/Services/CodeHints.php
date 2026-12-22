<?php

namespace App\Services;

use App\Models\Question;

/**
 * Menjelaskan KENAPA kode yang diketik pemain salah (soal Tulis kode dan Perbaiki kode).
 * Kode TIDAK pernah diserahkan ke Python; hasilnya dihitung CodeJudge. Dipanggil setelah jawaban dinilai salah,
 * jadi kelas ini tidak menentukan benar/salah. Kalau kesalahannya tidak dikenali, dipakai catatan soal.
 */
class CodeHints
{
    private const KEYWORDS = 'print|input|if|elif|else|for|while|def|return|try|except|in|and|or|not|len|range|int|str|float';

    public static function for(string $code, Question $q): string
    {
        $accepted = array_filter($q->accepted_answers ?? [], 'is_string');

        return self::syntax($code)
            ?? self::compare($code, $accepted)
            ?? self::judged($code, $q)
            ?? $q->wrong_note ?? '';
    }

    /** Kesalahan penulisan yang membuat Python menolak kodenya. Null kalau tidak ada yang dikenali. */
    public static function syntax(string $code): ?string
    {
        $depth = 0;
        $opener = null;   // [nomor baris, lebar indentasi] baris yang diakhiri titik dua
        foreach (preg_split('/\r\n|\r|\n/', str_replace("\t", '    ', $code)) as $i => $line) {
            $n = $i + 1;
            [$bare, $closed] = self::withoutStrings($line);
            if (! $closed) {
                return "Baris {$n}: tanda kutipnya belum ditutup. Setiap kutip pembuka harus punya pasangan yang sama.";
            }
            if (trim($bare) === '') {
                continue;
            }

            $indent = strlen($bare) - strlen(ltrim($bare));
            if ($opener !== null && $indent <= $opener[1]) {
                return "Baris {$n} harus menjorok ke dalam (4 spasi atau tombol Tab), karena baris {$opener[0]} diakhiri titik dua.";
            }
            $opener = null;

            if (preg_match('/\b('.self::KEYWORDS.')\s*\(/i', $bare, $m) && $m[1] !== strtolower($m[1])) {
                return "Baris {$n}: Python membedakan huruf besar dan kecil. Tulis ".strtolower($m[1]).", bukan {$m[1]}.";
            }

            foreach (str_split($bare) as $ch) {
                $depth += match ($ch) {
                    '(', '[', '{' => 1,
                    ')', ']', '}' => -1,
                    default => 0,
                };
                if ($depth < 0) {
                    return "Baris {$n}: ada kurung tutup yang kelebihan.";
                }
            }
            if ($depth > 0) {
                continue;   // isi kurung bisa berlanjut ke baris berikutnya
            }

            $text = trim($bare);
            if (preg_match('/^[A-Za-z_]\w*\s*=(?!=)[^=]*?([+\-*\/%]=)/', $text, $m)) {
                return "Baris {$n}: {$m[1]} sudah menghitung sekaligus menyimpan hasilnya, jadi tidak boleh ditulis setelah tanda =. Pilih salah satu cara, contoh: x {$m[1]} 5 atau x = x {$m[1][0]} 5.";
            }
            if (preg_match('/^(if|elif|else|for|while|def|try|except)\b/', $text, $m)) {
                if (! str_contains($text, ':')) {
                    return "Baris {$n}: setelah {$m[1]} harus ada titik dua (:) di akhir baris.";
                }
                $outside = preg_replace('/\([^()]*\)/', '', $text);
                if (in_array($m[1], ['if', 'elif', 'while'], true) && preg_match('/[^=!<>:+\-*\/%]=(?!=)/', $outside)) {
                    return "Baris {$n}: untuk membandingkan pakai == (dua tanda sama dengan). Satu tanda = artinya menyimpan nilai.";
                }
                if (str_ends_with($text, ':')) {
                    $opener = [$n, $indent];
                }
            }
        }

        return $depth > 0 ? 'Ada kurung yang belum ditutup. Hitung lagi: jumlah kurung buka dan tutup harus sama.' : null;
    }

    /** Kode yang hampir sama dengan jawaban benar: hanya beda tanda kutip atau huruf besar/kecil. */
    private static function compare(string $code, array $accepted): ?string
    {
        $plain = fn (string $c) => CodeNormalizer::normalize(str_replace(['"', "'"], '', $c));
        $quotes = fn (string $c) => substr_count($c, '"') + substr_count($c, "'");

        foreach ($accepted as $answer) {
            if ($plain($code) === $plain($answer) && $quotes($code) !== $quotes($answer)) {
                return $quotes($code) < $quotes($answer)
                    ? 'Ada teks yang belum diberi tanda kutip. Tanpa kutip, Python menganggapnya nama variabel yang belum dibuat, jadi programnya error.'
                    : 'Ada tanda kutip yang seharusnya tidak ada. Nama variabel atau angka di dalam kutip dibaca sebagai teks biasa, bukan isinya.';
            }
        }
        foreach ($accepted as $answer) {
            if (strtolower(CodeNormalizer::normalize($code)) === strtolower(CodeNormalizer::normalize($answer))) {
                return 'Hampir benar, bedanya hanya huruf besar dan kecil. Python menganggap nama dan Nama sebagai dua hal yang berbeda, dan isi teks harus sama persis dengan target.';
            }
        }

        return null;
    }

    /** Alasan dari CodeJudge (hasil kodenya, error, atau instruksi yang belum diikuti), ditambah catatan soal. */
    private static function judged(string $code, Question $q): ?string
    {
        $note = CodeJudge::judge($code, $q)['note'] ?? '';

        return $note === '' ? null : trim($note.' '.$q->wrong_note);
    }

    /** Baris tanpa isi teks dan komentar, dan apakah semua kutipnya tertutup. @return array{string, bool} */
    private static function withoutStrings(string $line): array
    {
        $bare = '';
        $quote = null;
        for ($i = 0, $len = strlen($line); $i < $len; $i++) {
            $ch = $line[$i];
            if ($quote !== null) {
                if ($ch === '\\') {
                    $i++;
                } elseif ($ch === $quote) {
                    $quote = null;
                    $bare .= $ch;
                }
            } elseif ($ch === '#') {
                break;
            } else {
                $quote = ($ch === '"' || $ch === "'") ? $ch : null;
                $bare .= $ch;
            }
        }

        return [$bare, $quote === null];
    }
}
