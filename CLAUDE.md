# CLAUDE.md: aturan kerja di repo YoPython

Baca file ini sampai habis sebelum mengubah apa pun. Kalau ada permintaan yang bertentangan dengan aturan di sini, **tanya dulu**, jangan jalan sendiri.

## 1. Tentang proyek

YoPython adalah aplikasi kuis belajar Python dasar ala Duolingo, dibuat untuk mata kuliah Pemrograman Mobile.

- **Pemilik:** Firaas Ferdinal (Teknik Informatika, Universitas Esa Unggul).
- **Demo MVP:** 4 Januari 2027. Sampai demo, prioritasnya stabil dulu, baru fitur baru.
- **Fokus:** aplikasi Flutter (Android) dan panel admin. **PWA sudah dibatalkan** (14 Des 2026). Jangan dibuat ulang kecuali diminta.
- **Bahasa komunikasi:** Bahasa Indonesia santai (gue/lo). Semua teks yang tampil ke pemain atau admin juga Bahasa Indonesia.

## 2. Struktur folder

```
YoPython/
├── backend/            Laravel 12 + Filament 3.3 (Shield)
│   ├── app/            Model, Service (GameService, CodeNormalizer), Controller API, Filament admin
│   ├── config/yopython.php   Aturan game: nyawa, XP, final, kode reset
│   ├── database/
│   │   ├── migrations/
│   │   ├── seeders/    CurriculumSeeder membaca data/curriculum.json
│   │   └── data/curriculum.json   Semua materi dan soal (Tahap > Topik > Lesson > Soal)
│   ├── routes/api.php  Semua endpoint API aplikasi
│   └── tests/Feature/  Test API, admin, keamanan, dan materi
├── mobile/             Aplikasi Flutter (Dart)
│   └── lib/            models/, services/ (api_client, api_config), screens/, widgets/
├── docs/               BRD, PRD, dan dokumen panduan
├── docker/             Infrastruktur: php/, nginx/, db/
├── docker-compose.yml  Service: php, nginx, db (MariaDB 10.11), mailpit
├── CLAUDE.md
└── README.md
```

Aturan struktur:
- Kode backend **hanya** di `backend/`, kode aplikasi **hanya** di `mobile/`, dokumen **hanya** di `docs/`, konfigurasi Docker **hanya** di `docker/`.
- Jangan membuat folder baru di root tanpa izin.
- Jangan menyalin kode dari backend ke mobile atau sebaliknya. Aplikasi bicara ke backend hanya lewat API.

## 3. Lingkungan kerja

- **Windows:** `C:\Development\YoPython` untuk Flutter dan git.
- **WSL:** `/root/perkuliahan/yopython` untuk Docker backend. Sinkronisasi antar keduanya lewat `git push` / `git pull`.
- Perintah backend dijalankan di dalam container: `docker compose exec php php artisan ...`
- Kalau `docker/nginx/default.conf` diubah, jalankan `docker compose up -d --force-recreate nginx`. Kalau `docker/php/docker-entrypoint.sh` diubah, jalankan `docker compose build php`.

## 4. Aturan wajib (jangan dilanggar)

### Keamanan
- **`.env` tidak boleh terlihat** di layar, log, respons API, atau aplikasi. Jangan membaca isinya ke chat, jangan di-commit, jangan disalin ke `mobile/`.
- Tidak ada rahasia (password, API key, token) di kode Flutter.
- Endpoint login, daftar, dan lupa password wajib punya rate limit (anti brute force). Jangan melonggarkan batasnya.
- Setiap data dicek pemiliknya: pemain hanya bisa membaca dan mengubah datanya sendiri.
- **Kunci jawaban tidak pernah dikirim ke aplikasi sebelum pemain menjawab.** Untuk soal tulis kode dan perbaiki kode, `accepted_answers` tidak boleh ada di payload soal.
- Setiap aturan keamanan baru wajib punya feature test.

### Kode
- **DRY:** jangan menduplikasi kode. Pakai helper, service, atau widget yang sudah ada (misalnya `widgets/form_fields.dart`, `GameService`, `CodeNormalizer`).
- Ikuti pola yang sudah ada. Jangan mengganti library, framework, atau versi (Laravel 12, Filament 3.3, Flutter, MariaDB) tanpa izin.
- Aturan game (nyawa, XP, waktu final, nilai lulus) **hanya** di `backend/config/yopython.php`. Jangan menulis angka itu langsung di kode.

### File dan git
- **Minta izin dulu** sebelum menghapus file, dan tunjukkan apa saja yang akan dihapus. **Backup dulu** sebelum menghapus.
- **Jangan commit atau push** kecuali diminta. Jangan memakai `git add -A`; tambahkan file dengan nama.
- Jangan mengubah `docker/db/data/` atau `docker/nginx/ssl/` (data database dan sertifikat).

## 5. Aturan materi dan soal

Urutan topik (unit) tidak boleh diubah tanpa izin:

| Unit | Materi |
|---|---|
| 1 | print, komentar, sep, end |
| 2 | Variabel (=, +=) |
| 3 | Tipe data (type, int, float, str, bool, perbandingan sederhana) |
| 4 | Operator (`// % **`, `!= >= <=`, and/or/not) |
| 5 | input, f-string, round, format |
| 6 | String (len, index, slicing, upper/lower/strip/replace, in) |
| 7 | if / elif / else |
| 8 | for, while, range, break, continue |
| 9 | List (append, remove, sum, max, min) |
| 10 | Fungsi (def, return) |
| 11 | Dictionary dan tuple |
| 12 | try / except, studi kasus |

Tahap: **Beginner 1** = Unit 1–6, **Beginner 2** = Unit 7–12.

- **Soal tidak boleh memakai materi dari unit sesudahnya.** Contoh: soal Unit 3 tidak boleh memakai `if` atau `len`. Materi unit sebelumnya boleh dipakai seperlunya.
- **Lesson Mix** (2 per unit, mulai Unit 2) satu-satunya tempat soal sengaja mencampur materi beberapa unit, tetap hanya sampai unit itu.
- Urutan lesson di tiap unit: lesson materi → **Perbaiki kode** → **Lesson Mix 1** → **Lesson Mix 2** → **Final** (berwaktu). Unit 6 dan 12 ditutup **Ujian**.
- Tingkat kesulitan naik per unit, tapi tetap sesuai kemampuan di unit itu.
- **Setiap kunci jawaban diverifikasi dengan menjalankan kodenya** di Python. Jangan menulis output dari kepala.
- Pilihan jawaban yang salah tidak boleh ada yang ternyata benar juga.
- **Soal yang jawabannya error** (SyntaxError, NameError, dll.) wajib punya konteks: tulis dulu baris yang benar, baru baris yang salah. Contoh: `nama1 = "Budi"` lalu `print(1nama)`, bukan satu baris `1nama = "Budi"` saja.
- Soal error tidak boleh sempat mencetak sesuatu sebelum error, supaya jawabannya tidak ambigu.
- Nama error baru boleh ditanyakan kalau sudah dijelaskan di kartu materi lesson itu atau lesson sebelumnya.
- **Penjelasan salah harus menjelaskan kenapa**, bukan kalimat umum seperti "Coba telusuri kodenya" atau "Tidak ada yang dicetak", dan bukan sekadar kunci jawaban.
- Soal **Perbaiki kode**: kode awalnya harus benar-benar salah (error atau output beda dari target).
- Tipe soal yang ada: `output`, `fill`, `parsons`, `spot_bug`, `write_code`, `fix_code`. Jangan menambah tipe baru tanpa izin.
- Setelah mengubah `curriculum.json`: jalankan seeder (aman diulang, tidak membuat soal dobel) dan test materi.

## 6. Sebelum bilang "selesai"

Jalankan dan pastikan lolos:

```bash
# WSL / backend
docker compose exec php php artisan test
```
```powershell
# Windows / mobile
cd mobile
dart format lib
flutter analyze   # harus "No issues found!"
```

Laporkan hasilnya apa adanya. Kalau ada yang gagal atau belum bisa dites, bilang terus terang.

## 7. Hal yang tidak boleh dilakukan tanpa izin

- Menambah fitur di luar yang diminta, atau "sekalian merapikan" bagian lain.
- Mengubah struktur folder, skema database yang sudah ada, atau format `curriculum.json`.
- Menghidupkan lagi PWA.
- Mengubah aturan game atau angka di `config/yopython.php`.
- Menghapus atau mengganti soal yang sudah ada tanpa menjelaskan alasannya.
