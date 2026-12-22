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
    private const CONTROL_DOMAIN = 'gmail.com';

    /** @var (Closure(string): (array|false))|null pengganti DNS asli di test */
    public static ?Closure $resolver = null;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $domain = Str::lower(Str::afterLast((string) $value, '@'));

        // Sebagian jaringan (tanpa internet, Wi-Fi dengan halaman login) menjawab "tidak ada" untuk SEMUA domain.
        // Kalau Gmail pun dianggap tidak ada, yang rusak DNS-nya, jadi jangan menghalangi orang mendaftar.
        if (self::hasMailServer($domain) === false && self::hasMailServer(self::CONTROL_DOMAIN) === true) {
            $fail("Domain {$domain} tidak bisa menerima email. Cek lagi penulisannya.");
        }
    }

    /** Null kalau DNS tidak menjawab. */
    private static function hasMailServer(string $domain): ?bool
    {
        $records = self::$resolver ? (self::$resolver)($domain) : @dns_get_record($domain, DNS_MX);
        if ($records === false) {
            return null;
        }

        // Tujuan kosong atau "." berarti domain itu menyatakan tidak menerima email (RFC 7505).
        return array_filter($records, fn (array $r) => trim($r['target'] ?? '', '.') !== '') !== [];
    }
}
