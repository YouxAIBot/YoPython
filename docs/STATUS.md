# Status dan goals

## Goals

Sumber: BRD bagian 2. Semua pekerjaan harus mendukung salah satunya.

| # | Goal | Ukuran |
|---|---|---|
| G1 | Pemula bisa menyelesaikan jalur Python dasar yang bertahap | pemain baru menamatkan lesson pertama < 5 menit setelah daftar |
| G2 | Pemain kembali belajar setiap hari | streak dan peringkat mingguan bekerja |
| G3 | Tim materi mengelola soal tanpa developer | semua materi bisa dibuat dan diperbaiki di Filament |
| G4 | Data jawaban dipakai memperbaiki materi | jawaban dan durasi tercatat |

Prinsip produk (PRD 1.4): lesson singkat, setiap jawaban salah disertai penjelasan, konsisten lebih penting daripada cepat, sederhana untuk dibangun.

**Target terdekat: demo MVP 4 Januari 2027.**

Di luar cakupan: AI assistant, menjalankan kode pemain, obrolan antar pemain, pembayaran, iOS, Play Store.

## Keputusan yang berlaku

| Tanggal | Keputusan |
|---|---|
| 12 Des 2026 | Aplikasi dibuat dengan Flutter untuk Android |
| 12 Des 2026 | Peringkat mingguan masuk MVP |
| 12 Des 2026 | Nyawa pulih 1 setiap 5 menit |
| 14 Des 2026 | Materi dibagi dua tahap: Beginner 1 dan Beginner 2 |
| 14 Des 2026 | Setiap unit ditutup final berwaktu, setiap tahap ditutup ujian, lulus 80% |
| 14 Des 2026 | Pemain mengetik kode di soal Tulis kode dan Perbaiki kode |
| 14 Des 2026 | Dua Lesson Mix per unit, mulai Unit 2 |
| 14 Des 2026 | Variabel di Unit 2, Tipe Data di Unit 3 |
| 22 Des 2026 | Pendaftar memasukkan kode dari email sebelum akunnya dibuat |
| 22 Des 2026 | Kode dinilai dari hasil dan instruksinya, bukan dari tulisannya |
| 22 Des 2026 | Pemain boleh lompat ke unit terkunci lewat tes: 5 soal per unit sebelumnya, lulus 80%, tanpa XP |

## Cakupan BRD dan PRD

[BRD](BRD.md) dan [PRD](PRD.md) versi 2.0 hanya memuat persyaratan yang sudah ada di aplikasi. Fitur yang belum dibuat ada di BRD bagian 8. Lokasi kode setiap fitur ada di [PETA-FITUR.md](PETA-FITUR.md).

Keterbatasan yang perlu diingat:

| Bagian | Keadaan sekarang |
|---|---|
| Divisi | Hanya nama dari total XP. Semua pemain berada di satu papan |
| Zona naik | Hanya tampilan, belum ada naik dan turun divisi |
| Ubah nama | API sudah menerima `name`, layarnya belum ada |
| Pratinjau soal | Menampilkan soal dan kunci, belum bisa dicoba dijawab |
| Tindakan ke pemain | Dicatat di `laravel.log`, belum di halaman log aktivitas |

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

Suara, animasi, lupa kata sandi lewat Gmail, final berwaktu, tes lompat, Tulis kode, dan Perbaiki kode.
