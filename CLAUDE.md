# CLAUDE.md: aturan kerja di repo YoPython

Baca file ini sampai habis sebelum mengubah apa pun. Kalau ada permintaan yang bertentangan dengan aturan di sini, **tanya dulu**, jangan jalan sendiri.

## 1. Proyek dan goals

YoPython adalah aplikasi kuis belajar Python dasar ala Duolingo untuk mata kuliah Pemrograman Mobile.
Pemilik: Firaas Ferdinal (Teknik Informatika, Universitas Esa Unggul).

| | Goal |
|---|---|
| G1 | Pemula bisa menyelesaikan jalur Python dasar yang bertahap |
| G2 | Pemain kembali belajar setiap hari |
| G3 | Tim materi mengelola soal tanpa developer |
| G4 | Data jawaban dipakai memperbaiki materi |

- **Demo MVP: 4 Januari 2027.** Sampai demo: stabil dulu, baru fitur baru.
- **Fokus:** aplikasi Flutter Android dan panel admin.
- **Di luar cakupan:** AI assistant, menjalankan kode pemain, obrolan, pembayaran, iOS, Play Store.
- **Bahasa:** ke pemilik pakai Bahasa Indonesia santai (gue/lo). Semua teks aplikasi dan admin Bahasa Indonesia.

## 2. Cara kerja setiap tugas

1. **Cocokkan dengan goals.** Tugas mendukung G1–G4 dan tidak di luar cakupan? Kalau ragu, tanya.
2. **Buka peta, jangan menebak.** Baca satu dokumen yang sesuai:

   | Butuh | Baca |
   |---|---|
   | Letak kode sebuah fitur | `docs/PETA-FITUR.md` |
   | Bentuk API, field, tabel, kode error | `docs/API-DAN-DATA.md` |
   | Mencari penyebab error | `docs/DEBUG.md` |
   | Status, celah (K-xx), keputusan | `docs/STATUS.md` |
   | Kebutuhan dan cara kerja produk | `docs/BRD.md`, `docs/PRD.md` |
   | Fungsi dan isi satu file Dart | `docs/flutter/`, susunannya sama dengan `mobile/lib/` |

3. **Ubah sekecil mungkin**, di file yang ditunjuk peta. Temuan lain dilaporkan, tidak ikut diperbaiki.
4. **Jalankan cek** di bagian 8.
5. **Perbarui dokumen** yang barisnya berubah, di perubahan yang sama. Kalau dokumen dan kode berbeda, kode yang benar.

## 3. Struktur folder

| Folder | Isi |
|---|---|
| `backend/` | Laravel 12 + Filament 3.3 (Shield): API, admin, database, materi, test |
| `mobile/` | Aplikasi Flutter (Dart) |
| `docs/` | BRD, PRD, dan peta proyek |
| `docker/` | `php/`, `nginx/`, `db/` |

- Kode tidak keluar dari foldernya. Folder baru di root butuh izin.
- Aplikasi bicara ke backend hanya lewat API, dan hanya lewat `ApiClient`.

## 4. Lingkungan kerja

- **Windows** `C:\Development\YoPython`: Flutter dan git.
- **WSL** `/root/perkuliahan/yopython`: Docker backend. Sinkron lewat `git push` / `git pull`.
- Perintah backend: `docker compose exec php php artisan ...`
- `docker/nginx/default.conf` berubah → `docker compose up -d --force-recreate nginx`
- `docker/php/docker-entrypoint.sh` berubah → `docker compose build php`
- `backend/.env` ditulis ulang setiap container start, jadi ubah di `docker-entrypoint.sh`. Rahasia (database, Gmail) hanya di `.env` root di WSL.

## 5. Aturan wajib

### Keamanan
- **`.env` tidak boleh terlihat** di layar, log, respons API, atau aplikasi. Jangan membaca isinya ke chat, jangan di-commit, jangan disalin ke `mobile/`.
- **Tidak ada file `.env.*` di repo**, termasuk `.env.example`. Sebelum bilang aman, cari rahasia di semua file: `git grep -nE "(PASSWORD|SECRET|TOKEN|KEY)=.+"`.
- Tidak ada rahasia (password, API key, token) di kode Flutter.
- Login, daftar, dan lupa password wajib punya rate limit. Jangan melonggarkan batasnya.
- Pemain hanya bisa membaca dan mengubah datanya sendiri.
- **Kunci jawaban tidak pernah dikirim sebelum pemain menjawab.** Kolom `correct_index`, `bug_line`, `answer`, dan `accepted_answers` tidak boleh ada di `questionPayload`.
- **Kode pemain tidak pernah dijalankan** oleh Python, `eval`, atau shell. Dicocokkan lewat `CodeNormalizer`, lalu hasilnya dihitung penerjemah mini (`CodeJudge` + `Services/MiniPython`). Fitur yang tidak dikenal harus melempar `Unsupported`, jangan ditebak.
- Halaman admin baru wajib punya policy, lalu `shield:generate --all --panel=admin --option=permissions`.
- Setiap aturan keamanan baru wajib punya feature test.

### Kode
- **Dokumen kode Flutter:** mengubah file di `mobile/lib/` berarti memperbarui dokumennya di `docs/flutter/`. Potongan "Cari kode ini" harus tetap ada di kodenya.
- **DRY:** pakai yang sudah ada (`GameService`, `CodeNormalizer`, `CodeJudge`, `CodeHints`, `PlayerAdmin`, `PublishStatus`, `widgets/form_fields.dart`, `widgets/states.dart`).
- Logika game hanya di `GameService`. Controller tetap tipis. Flutter tidak menilai jawaban.
- Angka aturan game hanya di `backend/config/yopython.php`.
- Jangan mengganti library, framework, atau versi tanpa izin.

### File, git, dan data
- **Minta izin dulu** sebelum menghapus file, tunjukkan daftarnya, dan **backup dulu**.
- **Jangan commit atau push** kecuali diminta. Jangan memakai `git add -A`; tambahkan file dengan nama.
- Jangan menyentuh `docker/db/data/` atau `docker/nginx/ssl/`.
- **Jangan menjalankan `project:init` (alias `dci`) atau `migrate:fresh`**: semua akun dan progres terhapus.
- `CurriculumSeeder` aman dijalankan ulang: editan admin tidak ditimpa. **Jangan memakai `SEED_OVERWRITE=1`** tanpa izin, itu menghapus editan admin.

## 6. Aturan materi dan soal

Urutan topik tidak boleh diubah tanpa izin:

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

**Beginner 1** = Unit 1–6, **Beginner 2** = Unit 7–12.

- **Slug tidak selalu sama dengan nomor unit** (Unit 2 memakai `u3...`, Unit 3 memakai `u2...`). Jangan mengganti slug yang sudah terbit: progres pemain menempel di situ.
- **Soal tidak boleh memakai materi dari unit sesudahnya.** Materi unit sebelumnya boleh dipakai seperlunya.
- **Lesson Mix** (2 per unit, mulai Unit 2) satu-satunya tempat soal sengaja mencampur materi beberapa unit, tetap hanya sampai unit itu.
- Urutan lesson: materi → **Perbaiki kode** → **Lesson Mix 1** → **Lesson Mix 2** → **Final**. Unit 6 dan 12 ditutup **Ujian**.
- Tingkat kesulitan naik per unit, tapi tetap sesuai kemampuan di unit itu.
- **Setiap kunci jawaban diverifikasi dengan menjalankan kodenya** di Python (di komputer pembuat soal, bukan di server). Jangan menulis output dari kepala.
- Pilihan yang salah tidak boleh ternyata benar juga.
- **Soal yang jawabannya error** wajib punya konteks: baris yang benar dulu, baru baris yang salah. Contoh: `nama1 = "Budi"` lalu `print(1nama)`.
- Soal error tidak boleh sempat mencetak sesuatu sebelum error.
- Nama error baru boleh ditanyakan setelah dijelaskan di kartu materi.
- **Penjelasan salah harus menjelaskan kenapa**, bukan kalimat umum dan bukan sekadar kunci jawaban.
- **Perbaiki kode**: kode awalnya harus benar-benar salah.
- Jenis soal: `output`, `fill`, `parsons`, `spot_bug`, `write_code`, `fix_code`. Jenis baru butuh izin dan menyentuh semua titik di tabel "Jenis soal" PETA-FITUR.md.

## 7. Tidak boleh tanpa izin

- Menambah fitur di luar yang diminta, atau "sekalian merapikan" bagian lain.
- Mengubah struktur folder, skema database, format `curriculum.json`, atau bentuk respons API.
- Mengubah angka di `config/yopython.php`.
- Menghapus atau mengganti soal tanpa menjelaskan alasannya.
- Menghidupkan lagi fitur yang sudah dibuang: PWA dan target harian.

## 8. Sebelum bilang "selesai"

Memperbaiki bug: tulis test yang gagal dulu, perbaiki, lalu pastikan **semua** test lulus.

```bash
# WSL
docker compose exec php php artisan test
```
```powershell
# Windows
cd mobile
dart format lib
flutter analyze   # harus "No issues found!"
flutter test
```

Laporkan hasilnya apa adanya, termasuk yang gagal atau belum bisa dites. Lalu cek: dokumen yang barisnya berubah sudah diperbarui?
