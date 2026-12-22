# Panduan debug

Cari lapisan yang rusak dulu, baru buka filenya. Urutannya selalu sama:

```
1. Container hidup?      docker compose ps
2. API menjawab?         curl -i http://127.0.0.1/api/me      → harus 401 JSON
3. Isi balasan benar?    bandingkan dengan API-DAN-DATA.md
4. Data di database?     php artisan tinker, atau panel admin
5. Tampilan salah?       layar di PETA-FITUR.md
```

Kalau nomor 2 benar tapi aplikasi gagal, masalahnya di alamat (`api_config.dart`) atau jaringan. Kalau nomor 3 salah, masalahnya di backend.

Semua perintah `php artisan` dijalankan di WSL dengan awalan `docker compose exec php`.

## Gejala → penyebab

### Server dan jaringan

| Gejala | Biasanya | Cek |
|---|---|---|
| 502 Bad Gateway | container `php` mati atau masih menyala | `docker compose ps -a`, `docker compose logs --tail=40 php` |
| `exec docker-entrypoint.sh: no such file or directory` | file `.sh` berakhiran CRLF dari Windows | `.gitattributes` memaksa LF; lalu `docker compose build php` |
| Perubahan `docker/nginx/default.conf` tidak terasa | file dipasang saat container dibuat | `docker compose up -d --force-recreate nginx` |
| Perubahan `docker-entrypoint.sh` tidak terasa | tertanam di image | `docker compose build php && docker compose up -d` |
| Perubahan `backend/.env` hilang | ditulis ulang setiap container start | ubah di `docker/php/docker-entrypoint.sh` |
| Aplikasi menampilkan logo menangis | server tidak terjangkau | emulator `http://10.0.2.2/api`; HP asli `flutter run --dart-define=API_URL=http://<IP-laptop>/api`, satu Wi-Fi |
| Error 500 | exception di Laravel | `backend/storage/logs/laravel.log` |

### Akun

| Gejala | Biasanya | Cek |
|---|---|---|
| "Domain ... tidak bisa menerima email" saat daftar | domain salah ketik atau tidak punya catatan MX | `docker compose exec php php -r 'var_dump(dns_get_record("DOMAIN", DNS_MX));'`; kalau DNS mati atau Gmail pun dianggap tidak ada, pendaftaran tetap diizinkan |
| "Kode belum bisa dikirim" saat daftar | server email tidak terjangkau atau App Password salah | cari `Email kode pendaftaran gagal dikirim` di `laravel.log`; darurat: kosongkan `GMAIL_*` di `.env` root, `docker compose up -d`, lalu ambil kode di Mailpit |
| 429 saat login | terkunci setelah 5 gagal | tunggu 15 menit; saat development: `php artisan cache:clear` |
| Email kode tidak datang ke Gmail | `GMAIL_ADDRESS` / `GMAIL_APP_PASSWORD` di `.env` root kosong, jadi email masuk Mailpit | `docker compose logs php` menampilkan "Email dikirim lewat Gmail" atau "Email masuk ke Mailpit" |
| Sudah lewat Gmail tapi tetap tidak datang | App Password salah, port 465 diblokir jaringan, masuk spam, atau emailnya tidak terdaftar | cari `Email kode reset gagal dikirim` di `backend/storage/logs/laravel.log` |
| Tiba-tiba harus login lagi | token 30 hari habis, kata sandi diganti, atau akun disuspend | `personal_access_tokens`, `users.suspended_at` |
| Pemain tidak muncul di peringkat | disuspend, atau tidak punya role `player` | `GS::leaderboard` |

### Kuis

| Gejala | Biasanya | Cek |
|---|---|---|
| Jawaban Tulis/Perbaiki kode benar tapi disalahkan | kodenya memakai fitur di luar `MiniPython`, atau tidak memakai cara yang disebut soal | baca alasannya di balasan `note`; cek `CodeJudge::judge($kode, $q)` di tinker (`null` = fitur belum dikenal); tambah jawabannya di `accepted_answers` atau fiturnya di `MiniPython` beserta contoh di `tests/fixtures/code_judge.json` |
| Penjelasan salah tidak cocok dengan kesalahannya | pola `CodeHints` terlalu longgar | tambahkan kasusnya ke test `K-07`, lalu perbaiki |
| Susun kode benar tapi merah | penilaian server dan tampilan berbeda | `GS::isCorrect` dan `parsons_view._isRight` harus sama-sama membandingkan isi baris |
| Pilihan benar tidak cocok | indeks mulai dari 0, bukan 1 | `correct_index`, `bug_line` |
| Soal menampilkan tampilan Prediksi output yang aneh | jenis soal baru belum dikenal Flutter | `default` di `questionFromJson` |
| Lesson terkunci terus | ada lesson sebelumnya yang belum tamat, atau final belum lulus | `GS::lessonStatuses`, `lesson_progress.completed_at` |
| Lesson tidak muncul | lesson, topik, atau **tahap** belum Terbit | kolom `status` di ketiga tabel |
| Final langsung habis waktu | `deadline_at` atau zona waktu | `quiz_attempts`, `APP_TIMEZONE` harus `Asia/Jakarta` |
| XP di atas perkiraan | soal yang pernah benar 5 XP, bonus sempurna +5, ulang +5 | `GS::attemptXp`, `finish` |

### Materi dan admin

| Gejala | Biasanya | Cek |
|---|---|---|
| Soal baru di `curriculum.json` tidak masuk ke satu soal tertentu | soal itu sudah diedit admin, jadi dilewati; namanya ditampilkan seeder | pakai versi admin, atau timpa semuanya: `docker compose exec -e SEED_OVERWRITE=1 php php artisan db:seed --class=CurriculumSeeder --force` |
| Soal yang dihapus di admin muncul lagi | seeder membuat ulang soal yang tidak ada | jadikan Draft, jangan dihapus |
| Soal yang dihapus dari JSON masih muncul | seeder tidak menghapus apa pun | hapus atau jadikan Draft di admin |
| Soal baru belum muncul | seeder belum dijalankan | `php artisan db:seed --class=CurriculumSeeder --force` |
| Slug `u3...` ada di Unit 2 | memang begitu | "Jebakan slug" di PETA-FITUR.md |
| Menu admin hilang / 403 | izin Shield belum dibuat | `php artisan shield:generate --all --panel=admin --option=permissions` |

## Perintah yang sering dipakai

```bash
php artisan test                               # memakai SQLite di memori, database asli aman
php artisan test --filter="final berwaktu"     # satu test
php artisan route:list --path=api
php artisan tinker
php artisan migrate --force
php artisan db:seed --class=CurriculumSeeder --force
```

```php
// tinker: keadaan satu pemain
$u = App\Models\User::where('email', 'EMAIL')->first();
app(App\Services\GameService::class)->profile($u);
$u->lessonProgress()->with('lesson:id,slug,title')->get();

// tinker: kenapa kode ini disalahkan?
$q = App\Models\Question::where('slug', 'SLUG')->first();
App\Services\CodeNormalizer::normalize("KODE PEMAIN");
array_map([App\Services\CodeNormalizer::class, 'normalize'], $q->accepted_answers);
```

> **Jangan jalankan `php artisan project:init` (alias `dci`)** di database yang ada isinya. Perintah itu memakai `migrate:fresh`: semua akun, progres, dan editan materi terhapus.
