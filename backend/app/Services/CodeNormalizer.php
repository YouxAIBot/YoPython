<?php

namespace App\Services;

/**
 * Merapikan kode Python tulisan pemain supaya bisa dibandingkan dengan jawaban yang ditulis admin
 * (soal "Tulis kode", penilaian cara A). Kode TIDAK pernah dijalankan.
 *
 * Yang dianggap sama:
 * - spasi berlebih di luar teks: print( "Halo" ) = print("Halo"), x=1 = x = 1
 * - tanda kutip: 'Halo' = "Halo" (selama teksnya tidak berisi tanda kutip)
 * - baris kosong, spasi di akhir baris, dan baris yang hanya berisi komentar
 * - lebar indentasi: 2 spasi, 4 spasi, atau Tab dianggap satu tingkat
 * Yang tetap dibedakan: huruf besar/kecil, isi teks di dalam tanda kutip, urutan baris.
 */
class CodeNormalizer
{
    private const SYMBOLS = '()[]{},:;=+-*/%<>!.&|^~@';

    public static function normalize(string $code): string
    {
        $lines = preg_split('/\r\n|\r|\n/', str_replace("\t", '    ', $code));
        $out = [];
        $indents = [0];   // tumpukan lebar indentasi yang sedang aktif

        foreach ($lines as $line) {
            $body = self::normalizeLine(ltrim($line));
            if ($body === '') {
                continue;   // baris kosong atau komentar saja
            }
            $width = strlen($line) - strlen(ltrim($line));
            if ($width > end($indents)) {
                $indents[] = $width;
            } else {
                while (count($indents) > 1 && $width < end($indents)) {
                    array_pop($indents);
                }
            }
            $out[] = str_repeat("\t", count($indents) - 1).$body;
        }

        return implode("\n", $out);
    }

    /** Satu baris tanpa indentasi: rapikan spasi di luar teks dan seragamkan tanda kutip. */
    private static function normalizeLine(string $line): string
    {
        $result = '';
        $len = strlen($line);
        $i = 0;
        while ($i < $len) {
            $ch = $line[$i];
            if ($ch === '#') {
                break;   // sisa baris adalah komentar
            }
            if ($ch === '"' || $ch === "'") {
                [$literal, $i] = self::readString($line, $i);
                $result .= $literal;

                continue;
            }
            if (ctype_space($ch)) {
                // Spasi di luar teks dipadatkan jadi satu, lalu dibuang kalau menempel ke simbol.
                while ($i < $len && ctype_space($line[$i])) {
                    $i++;
                }
                $next = $line[$i] ?? '';
                $prev = substr($result, -1);
                if ($result !== '' && $next !== '' && $next !== '#'
                    && ! str_contains(self::SYMBOLS, $prev) && ! str_contains(self::SYMBOLS, $next)) {
                    $result .= ' ';
                }

                continue;
            }
            $result .= $ch;
            $i++;
        }

        return rtrim($result);
    }

    /** Membaca satu teks berkutip mulai posisi $start. Mengembalikan [teks dengan kutip ganda, posisi sesudahnya]. */
    private static function readString(string $line, int $start): array
    {
        $quote = $line[$start];
        $len = strlen($line);
        $i = $start + 1;
        $inner = '';
        while ($i < $len && $line[$i] !== $quote) {
            if ($line[$i] === '\\' && $i + 1 < $len) {
                $inner .= $line[$i].$line[$i + 1];
                $i += 2;

                continue;
            }
            $inner .= $line[$i];
            $i++;
        }
        if ($i >= $len) {
            return [$quote.$inner, $len];   // kutip belum ditutup: kodenya error, jangan dilengkapi diam-diam
        }
        $i++;   // lewati kutip penutup

        // Awalan f-string/r-string tetap menempel di depan; kutip disamakan jadi " kalau aman.
        if ($quote === "'" && ! str_contains($inner, '"')) {
            $quote = '"';
        }

        return [$quote.$inner.$quote, $i];
    }

    public static function matches(string $given, array $accepted): bool
    {
        $normalized = self::normalize($given);
        if ($normalized === '') {
            return false;
        }
        foreach ($accepted as $answer) {
            if (is_string($answer) && $normalized === self::normalize($answer)) {
                return true;
            }
        }

        return false;
    }
}
