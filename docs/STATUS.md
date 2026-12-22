# Status dan goals

## Goals

Sumber: BRD §2 dan PRD §2. Semua pekerjaan harus mendukung salah satunya.

| # | Goal | Ukuran |
|---|---|---|
| G1 | Pemula bisa menyelesaikan jalur Python dasar yang bertahap | pemain baru menamatkan lesson pertama < 5 menit setelah daftar |
| G2 | Pemain kembali belajar setiap hari | streak dan peringkat mingguan bekerja |
| G3 | Tim materi mengelola soal tanpa developer | semua materi bisa dibuat dan diperbaiki di Filament |
| G4 | Data jawaban dipakai memperbaiki materi | jawaban dan durasi tercatat; analitik di v1.1 |

Prinsip produk (PRD §1.4): lesson singkat 3–5 menit, setiap jawaban salah disertai penjelasan, konsisten lebih penting daripada cepat, sederhana untuk dibangun.

**Target terdekat: demo MVP 4 Januari 2027.**

Di luar cakupan: AI assistant, menjalankan kode pemain di server, obrolan antar pemain, pembayaran, iOS, Play Store, PWA.

## Keputusan yang mengubah BRD/PRD

| Tanggal | Keputusan | Menggantikan |
|---|---|---|
| 12 Des 2026 | Aplikasi dibuat dengan Flutter | BRD §3.1 (PWA) |
| 12 Des 2026 | Leaderboard mingguan masuk MVP, lencana di v1.1 | PRD §3, BRD FR-U-61 |
| 12 Des 2026 | Nyawa pulih 1 tiap 5 menit | PRD §8 (4 jam) |
| 14 Des 2026 | Materi dibagi Tahap: Beginner 1 dan Beginner 2 | PRD §9 |
| 14 Des 2026 | Setiap topik ditutup final berwaktu, setiap tahap ditutup ujian, lulus 80% | tambahan |
| 14 Des 2026 | Pemain mengetik kode (Tulis kode, Perbaiki kode), dinilai dengan mencocokkan jawaban | PRD §2.2 "tidak mengetik kode"; larangan **menjalankan** kode tetap berlaku |
| 14 Des 2026 | Lesson Mix 2x per topik mulai Unit 2 | tambahan |
| 14 Des 2026 | Variabel jadi Unit 2, Tipe Data jadi Unit 3 | urutan awal |
| 14 Des 2026 | PWA dibatalkan, fokus Android dan panel admin | BRD §3.1, NFR-01, 30–32 |
| 22 Des 2026 | Pendaftar wajib memasukkan kode dari email sebelum akunnya dibuat | FR-U-06 "setelah daftar langsung masuk"; mendaftar sekarang butuh internet |
| 22 Des 2026 | Target harian dihapus dari pendaftaran, Profil, dan ringkasan | FR-U-02, US-01, PRD §1.4 |
| 22 Des 2026 | Pemain boleh lompat ke unit terkunci lewat tes berisi 5 soal acak per unit sebelumnya, lulus 80%, tanpa XP | FR-U-12 "lesson terbuka berurutan" |

## Cakupan BRD

✅ ada · 🟡 sebagian · ❌ belum. Lokasi kode tiap fitur ada di [PETA-FITUR.md](PETA-FITUR.md).

### Aplikasi

| Kode | Status | Catatan |
|---|---|---|
| FR-U-01 | 🟡 | satu layar sambutan, bukan 2–3 slide |
| FR-U-02 | ❌ | target harian dihapus 22 Des 2026; kolom `users.daily_target` dibiarkan, tidak dipakai |
| FR-U-03, 04, 05 | ✅ | email lupa kata sandi lewat Gmail kalau diisi di `.env` root, selain itu Mailpit |
| FR-U-06 | 🟡 | setelah daftar masuk ke Home, bukan langsung lesson pertama |
| FR-U-10 s.d. 15 | ✅ | |
| FR-U-20 s.d. 24 | ✅ | isian memakai pilihan jawaban, satu kotak |
| FR-U-25, 26, 27 | ❌ | v1.1 |
| FR-U-28 s.d. 33 | ✅ | |
| FR-U-40, 41 | ✅ | |
| FR-U-42 | ✅ | tanpa nyawa, XP lebih kecil |
| FR-U-43 | ✅ | |
| FR-U-44 | ❌ | v1.2 |
| FR-U-50, 52 | ✅ | |
| FR-U-51 | 🟡 | nama divisi dari total XP; semua pemain masih di satu papan |
| FR-U-53 | ❌ | zona naik hanya tampilan |
| FR-U-54 | ✅ | avatar berupa inisial |
| FR-U-60, 62 | ✅ | heatmap 14 hari |
| FR-U-61 | ❌ | v1.1 |
| FR-U-63 | 🟡 | belum ada layar ubah nama; API sudah menerima `name` |

### Panel admin

| Kode | Status | Catatan |
|---|---|---|
| FR-A-01 s.d. 05 | ❌ | dashboard analitik, v1.1 |
| FR-A-10 | ✅ | |
| FR-A-11, 12 | 🟡 | satu pemain per tindakan; nyawa selalu diisi penuh |
| FR-A-13 | 🟡 | belum ada kolom alasan |
| FR-A-14 | ❌ | |
| FR-A-15 | 🟡 | tindakan ke pemain dicatat di `laravel.log`, belum di halaman log aktivitas |
| FR-A-20, 21, 23, 35 | ✅ | |
| FR-A-22 | 🟡 | lesson dan soal bisa digeser, topik lewat nomor |
| FR-A-30, 32 | ✅ | |
| FR-A-31 | 🟡 | tanpa tingkat kesulitan dan XP per soal |
| FR-A-33 | 🟡 | pratinjau tampil, belum bisa dicoba dijawab |
| FR-A-34 | 🟡 | wajib isi per jenis; belum ada minimal 2 baris untuk susun kode |
| FR-A-36, 40 s.d. 43 | ❌ | v1.1 ke atas; datanya sudah dicatat |

## Celah

### Sudah diperbaiki (22 Des 2026)

Setiap baris dijaga test di `backend/tests/Feature/CelahTest.php`, jalankan dengan `--filter="K-01"` dan seterusnya.

| ID | Dulu | Sekarang |
|---|---|---|
| K-01 | Role tanpa izin bisa membuka dan menambah Tahap | `TrackPolicy`; test memeriksa semua halaman panel, termasuk yang ditambah nanti |
| K-02 | Kata sandi akun panel bawaan tertulis di `UserSeeder` | akun baru mendapat kata sandi acak yang ditampilkan sekali; akun lama tidak diubah |
| K-03 | Final memberi XP penuh setiap diulang | XP penuh hanya saat lulus pertama, berikutnya `xp_repeat_correct` (5) |
| K-04 | Seeder menimpa editan admin | editan admin dikenali lewat `seed_hash` dan dilewati |
| K-05 | Streak naik walau lesson tidak tamat | hanya naik kalau ada lesson tamat atau final lulus |
| K-06 | Mengulang lesson tamat mengurangi nyawa | tidak memakai nyawa (`uses_hearts`) |
| K-07 | Penjelasan salah soal ketik hanya berisi kunci | `CodeHints` mengenali kutip, kurung, titik dua, `= -=`, `=` di `if`, huruf besar, indentasi, dan jawaban yang langsung dicetak |
| K-13 | Kutip yang belum ditutup dinilai **benar** | `CodeNormalizer` tidak lagi melengkapi kutip |
| K-14 | Email saat daftar tidak dibuktikan milik pendaftar | akun baru dibuat setelah kode 6 angka benar (`RegistrationTest.php`) |
| K-15 | Kode yang benar tapi ditulis beda dari kunci disalahkan | `CodeJudge` menghitung hasilnya lewat `MiniPython` dan memeriksa instruksi soal (`CodeJudgeTest.php`) |

### Belum diperbaiki

| ID | Celah | Kenapa belum | Usulan |
|---|---|---|---|
| K-08 | Token login disimpan tanpa enkripsi di HP | butuh library baru | `flutter_secure_storage` setelah MVP |
| K-09 | `APP_DEBUG=true` dan API lewat HTTP | dibutuhkan saat development | wajib diubah sebelum dipakai publik |
| K-10 | Test Flutter baru mencakup pembacaan JSON (`mobile/test/models_test.dart`) | layar belum dites otomatis | widget test untuk `QuizScreen` |
| K-11 | Alat pembuat dan pemeriksa soal belum ada di repo | butuh folder baru | masukkan ke repo |
| K-12 | `/curriculum` mengirim semua soal setiap Home dimuat (±195 KB) | mengubah bentuk API, berisiko menjelang demo | kirim ringkasan saja |

## Rencana yang belum dibuat

- Petunjuk setelah dua kali salah di Tulis kode
- Tanda mahkota untuk topik yang tamat
- Uji coba 3–5 pemula dan perbaikannya
- Setelah MVP: kartu materi beranimasi, 2FA admin, hapus akun, backup harian, scan OWASP ZAP

## Perlu dites manual di HP

Suara, animasi, lupa kata sandi lewat Gmail, final berwaktu, Tulis kode, dan Perbaiki kode.
