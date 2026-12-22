<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/**
 * Domain email harus punya server penerima email (catatan MX di DNS), jadi alamat asal seperti siapa@blabla.test ditolak.
 * Ini TIDAK membuktikan kotak suratnya ada atau milik pendaftar; untuk itu perlu verifikasi kode.
 */
class ReceivesEmail implements ValidationRule
{
    /** @var (Closure(string): (array|false))|null pengganti DNS asli di test */
    public static ?Closure $resolver = null;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $domain = Str::lower(Str::afterLast((string) $value, '@'));
        $records = self::$resolver ? (self::$resolver)($domain) : @dns_get_record($domain, DNS_MX);

        // false = DNS tidak menjawab (misalnya laptop tanpa internet). Jangan menghalangi orang mendaftar.
        if ($records === false) {
            return;
        }

        // Tujuan kosong atau "." berarti domain itu menyatakan tidak menerima email (RFC 7505).
        $servers = array_filter($records, fn (array $r) => trim($r['target'] ?? '', '.') !== '');
        if ($servers === []) {
            $fail("Domain {$domain} tidak bisa menerima email. Cek lagi penulisannya.");
        }
    }
}
