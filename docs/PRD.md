# Product Requirements Document (PRD)

**YoPython: aplikasi belajar Python dasar berbasis kuis dan gamifikasi**

| | |
|---|---|
| Penyusun | Firaas Ferdinal |
| Versi | 2.0, 22 Desember 2026 |
| Target terdekat | Demo MVP, 4 Januari 2027 |

Dokumen ini menjelaskan bagaimana produk bekerja dari sisi pemain dan admin. Alasan bisnis dan kode persyaratan lengkap ada di BRD.

## 1. Ringkasan produk

### 1.1 Masalah

Pemula sering berhenti belajar Python karena materi terlalu teoretis, tidak ada latihan singkat yang rutin, dan pesan error terasa membingungkan.

### 1.2 Solusi

YoPython mengajarkan Python dasar lewat lesson singkat. Pemain menebak output, menyusun kode, menemukan bug, lalu menulis kodenya sendiri. Setiap jawaban salah disertai penjelasan. Motivasi dijaga dengan nyawa, XP, streak, dan peringkat mingguan.

### 1.3 Persona

| Persona | Latar belakang | Yang dibutuhkan |
|---|---|---|
| Rina, 17 tahun, siswi SMK | Belum pernah menulis kode, belajar lewat HP | Belajar singkat, tidak takut salah, penjelasan sederhana |
| Dimas, 21 tahun, mahasiswa | Sudah pernah belajar Python, waktunya terbatas | Bisa melompati materi yang sudah dikuasai |
| Bu Sari, 30 tahun, pekerja kantoran | Ingin pindah karier, belajar malam hari | Jalur yang terstruktur dan pengingat konsistensi |
| Admin materi | Menyusun dan merawat soal | Formulir yang mudah dan pratinjau soal |

### 1.4 Prinsip produk

1. **Singkat.** Satu lesson selesai dalam beberapa menit.
2. **Salah itu wajar.** Setiap jawaban salah selalu disertai penjelasan.
3. **Konsisten lebih penting daripada cepat.** Streak menghargai belajar setiap hari.
4. **Adil.** Kode yang hasilnya benar diterima, walaupun cara menulisnya berbeda.
5. **Sederhana.** Tidak memakai AI.

## 2. Tujuan produk

- Pemain baru menamatkan lesson pertama kurang dari 5 menit setelah mendaftar.
- Pemain terdorong kembali setiap hari lewat streak dan peringkat.
- Admin membuat dan memperbaiki soal tanpa bantuan developer.

## 3. Alur utama

### 3.1 Pemain baru

1. Membuka aplikasi dan melihat layar pembuka, lalu layar sambutan.
2. Menekan "Mulai belajar" dan mengisi nama, email, dan kata sandi.
3. Memasukkan kode 6 angka dari email.
4. Masuk ke Home. Lesson 1 di Unit 1 siap dimulai.
5. Menyelesaikan lesson dan melihat ringkasan XP serta streak 1 hari.

### 3.2 Mengerjakan lesson

1. Pemain menekan "Mulai lesson" di Home dan membaca kartu materi.
2. Soal muncul satu per satu.
3. Pemain menjawab, lalu menekan "Periksa".
4. Kalau benar, panel hijau tampil. Kalau salah, nyawa berkurang 1 dan panel merah menjelaskan sebabnya.
5. Soal yang salah muncul sekali lagi di akhir.
6. Ringkasan tampil, lalu lesson berikutnya terbuka.

### 3.3 Nyawa habis

1. Sesi berhenti. XP dari jawaban yang benar tetap tersimpan.
2. Layar menampilkan hitung mundur nyawa berikutnya.
3. Pemain bisa menunggu, atau mengerjakan latihan ulang yang tidak memakai nyawa. Latihan yang selesai memberi 1 nyawa.

### 3.4 Final dan ujian

1. Kartu materi menjelaskan jumlah soal, waktu, dan batas lulus.
2. Pemain menjawab tanpa melihat benar atau salahnya. Nyawa tidak berkurang.
3. Tes selesai saat semua soal dijawab atau waktu habis.
4. Hasil dan pembahasan setiap soal ditampilkan.
5. Kalau nilainya minimal 80%, unit berikutnya terbuka. Kalau belum, pemain bisa mencoba lagi.

### 3.5 Lompat ke unit lain

1. Pemain menekan "Lompat ke Unit ..." pada unit yang masih terkunci.
2. Aturan tes ditampilkan: jumlah soal, waktu, dan batas lulus.
3. Tes berisi soal acak dari Unit 1 sampai unit sebelum tujuan.
4. Kalau lulus, unit tujuan dan semua unit sebelumnya terbuka. XP didapat saat pemain mengerjakan lesson di dalamnya.
5. Kalau belum lulus, tidak ada yang terbuka. Pemain bisa mencoba lagi dengan soal yang berbeda.

Contoh: lompat ke Unit 11 berisi 50 soal, waktunya sekitar 38 menit, dan lulus dengan 40 jawaban benar.

### 3.6 Lupa kata sandi

1. Pemain memasukkan email.
2. Kode 6 angka dikirim ke email.
3. Pemain memasukkan kode dan kata sandi baru, lalu masuk lagi.

## 4. Layar aplikasi

Setiap layar yang mengambil data punya tiga keadaan tambahan: memuat, tidak ada internet, dan gagal dengan tombol "Coba lagi".

| Layar | Isi utama | Perilaku penting |
|---|---|---|
| Pembuka | Animasi logo dan suara | Langsung ke Home kalau sudah login |
| Sambutan | Judul, contoh soal, dua tombol | Hanya untuk yang belum login |
| Daftar dan Masuk | Dua tab dan formulir | Pesan kesalahan tampil di bawah isian |
| Kode verifikasi | Enam kotak angka | Diperiksa otomatis setelah angka keenam |
| Lupa kata sandi | Email, kode, kata sandi baru | Dua langkah dalam satu layar |
| Home | Tahap, unit, lesson, streak, nyawa, XP | Tombol lompat di unit terkunci |
| Kartu materi | Penjelasan, contoh kode, output | Selalu tampil sebelum kuis |
| Kuis | Pertanyaan, target output, tempat menjawab | Tombol "Periksa" menyala setelah jawaban lengkap |
| Ringkasan | XP, akurasi, waktu, streak | Pembahasan untuk tes berwaktu |
| Nyawa habis | Hitung mundur dan latihan ulang | Diperbarui otomatis saat nyawa pulih |
| Penjelasan tes lompat | Aturan tes | Angkanya mengikuti unit tujuan |
| Peringkat | Daftar pemain minggu ini | Posisi sendiri disorot |
| Profil | Statistik, suara, keaktifan 14 hari | Tombol keluar akun |

## 5. Jenis soal

| Jenis | Yang dilakukan pemain | Dinilai benar kalau |
|---|---|---|
| Prediksi output | Memilih apa yang dicetak kode | Pilihannya tepat |
| Isi bagian kosong | Memilih kata untuk kotak kosong | Pilihannya tepat |
| Susun kode | Mengetuk baris sesuai urutan | Urutannya tepat. Baris yang isinya sama boleh ditukar |
| Temukan bug | Menunjuk baris yang salah, lalu memilih perbaikan | Baris dan perbaikannya tepat |
| Tulis kode | Mengetik kode sendiri | Hasilnya sama dengan target dan instruksi diikuti |
| Perbaiki kode | Membetulkan kode di editor | Hasilnya sama dengan target dan instruksi diikuti |

### 5.1 Cara Tulis kode dinilai

Contoh soal: *Buat variabel `hobi` berisi "membaca", lalu cetak isinya.*

| Jawaban | Hasil | Sebabnya |
|---|---|---|
| Sama dengan kunci | Benar | |
| Ditambah variabel, fungsi, atau perulangan | Benar | Hasil sama, `hobi` tetap dipakai |
| `hobi = "mem" + "baca"` lalu dicetak | Benar | Hasil sama, `hobi` tetap dipakai |
| `print("membaca")` | Salah | Hasil ditulis langsung tanpa variabel |
| `hobby = "membaca"` lalu dicetak | Salah | Nama variabel tidak sesuai permintaan |

Server juga mencoba kode dengan data lain. Kode yang hanya kebetulan benar untuk satu nilai akan ketahuan, dan pemain diberi tahu contoh nilai yang membuatnya salah.

`import`, `class`, `lambda`, dan `input()` belum dikenal penilai. Jawaban yang memakainya harus sama dengan salah satu kunci.

## 6. User stories

### 6.1 Pemain

| Kode | Sebagai pemain, saya ingin | Diterima kalau |
|---|---|---|
| US-02 | mendaftar dengan email | Kode dari email benar, lalu Home terbuka |
| US-03 | melihat peta belajar | Status setiap lesson jelas, dan lesson terkunci menjelaskan cara membukanya |
| US-04 | membaca materi sebelum soal | Kartu materi selalu tampil lebih dulu |
| US-05 | menyusun kode | "Periksa" menyala setelah semua tempat terisi |
| US-06 | mengisi bagian kosong | Kata yang dipilih langsung terlihat di kode |
| US-07 | menemukan bug | Dinilai setelah baris dan perbaikan dipilih |
| US-08 | menebak output | Kunci tidak dikirim sebelum saya menjawab |
| US-09 | tahu kenapa jawaban saya salah | Penjelasan tampil di setiap jawaban salah |
| US-10 | punya nyawa sebagai tantangan | Mulai dari 5, berkurang saat salah, pulih setiap 5 menit |
| US-11 | menjaga streak | Bertambah kalau ada lesson yang tamat hari itu |
| US-12 | mendapat XP | 10 per soal benar pertama kali, terlihat di bagian atas |
| US-13 | melihat peringkat mingguan | Posisi saya disorot |
| US-14 | melihat keaktifan saya | Profil menampilkan 14 hari terakhir |
| US-15 | mengulang soal yang salah | Latihan tidak mengurangi nyawa |
| US-16 | menulis kode dengan cara saya sendiri | Kode diterima kalau hasil dan instruksinya benar |
| US-17 | melompati unit yang sudah saya kuasai | Lulus tes 80% membuka unit tujuan dan semua unit sebelumnya |
| US-18 | menguji diri di akhir unit | Final berwaktu dengan pembahasan |
| US-19 | mengganti kata sandi yang lupa | Kode dari email mengizinkan kata sandi baru |

### 6.2 Admin

| Kode | Sebagai admin, saya ingin | Diterima kalau |
|---|---|---|
| AD-01 | mengelola pemain | Bisa mencari, mengisi nyawa, mengatur ulang streak, dan menonaktifkan akun |
| AD-02 | mengatur tahap, unit, dan lesson | Materi draft tidak tampil di aplikasi |
| AD-03 | membuat soal tanpa menulis JSON | Formulir menyesuaikan jenis soal |
| AD-04 | melihat pratinjau soal | Soal, kunci, dan penjelasan tampil bersama |
| AD-05 | menulis penjelasan per kesalahan | Setiap pilihan bisa punya penjelasan sendiri |

## 7. Aturan produk

| Aturan | Nilai |
|---|---|
| Nyawa maksimal | 5 |
| Pemulihan nyawa | 1 setiap 5 menit |
| XP soal benar pertama kali | 10 |
| XP soal ulangan dan latihan | 5 |
| Bonus lesson sempurna | 5 |
| XP lulus final | 30, ditambah 10 kalau cepat |
| XP lulus ujian tahap | 80 |
| XP tes lompat | 0 |
| Batas lulus semua tes | 80% |
| Syarat streak | 1 lesson tamat atau final lulus per hari |
| Peringkat dimulai ulang | Senin 00.00 WIB |
| Soal salah di lesson | Diulang sekali di akhir |

Semua angka bisa diubah di server tanpa memperbarui aplikasi.

## 8. Kurikulum

### 8.1 Beginner 1

| Unit | Materi | Lesson | Soal |
|---|---|---|---|
| 1. Pengenalan | print, komentar, sep, end | 6 | 37 |
| 2. Variabel | Membuat, mengganti, dan memakai variabel | 8 | 54 |
| 3. Tipe Data | int, float, str, bool, dan mengubah tipe | 9 | 56 |
| 4. Operator | Hitungan, perbandingan, and, or, not | 9 | 61 |
| 5. Input dan Output | input, f-string, round, format | 8 | 53 |
| 6. String dasar | Panjang, indeks, potongan, dan method teks | 9 | 74 |

### 8.2 Beginner 2

| Unit | Materi | Lesson | Soal |
|---|---|---|---|
| 7. Percabangan | if, elif, else | 9 | 60 |
| 8. Perulangan | for, while, range, break, continue | 9 | 60 |
| 9. List | Menambah, menghapus, menghitung isi list | 9 | 60 |
| 10. Fungsi | def dan return | 9 | 62 |
| 11. Dictionary dan tuple | Menyimpan data berpasangan | 9 | 60 |
| 12. Studi kasus gabungan | try, except, dan gabungan semua materi | 9 | 76 |

Totalnya 103 lesson dan 713 soal.

### 8.3 Susunan satu unit

1. Lesson materi.
2. Lesson Perbaiki kode.
3. Dua Lesson Mix, mulai Unit 2. Isinya mencampur materi unit itu dan unit sebelumnya.
4. Final berwaktu.
5. Ujian tahap, hanya di Unit 6 dan Unit 12.

Soal tidak pernah memakai materi dari unit sesudahnya.

## 9. Panel admin

| Menu | Kegunaan |
|---|---|
| Tahap | Mengatur Beginner 1 dan Beginner 2 |
| Topik & Lesson | Mengatur unit, lesson, dan soal di dalamnya |
| Pemain | Mencari pemain, mengisi nyawa, mengatur ulang streak, menonaktifkan akun |
| Administration | Akun admin, peran, izin, dan log aktivitas |

Alur menerbitkan soal: **Draft**, lalu **Siap Ditinjau**, lalu **Terbit**. Pemain hanya melihat yang sudah Terbit.

## 10. Kualitas yang harus dijaga

| Bidang | Ketentuan |
|---|---|
| Keamanan | Penilaian di server, kunci tidak dikirim lebih dulu, login dibatasi, kode pemain tidak dijalankan |
| Kinerja | Perpindahan soal terasa langsung karena soal dimuat di awal |
| Tampilan | Nyaman di layar HP mulai lebar 360, tombol mudah dijangkau jempol |
| Bahasa | Semua teks memakai Bahasa Indonesia yang ramah |
| Pemeliharaan | Materi diubah lewat panel admin tanpa memperbarui aplikasi |

## 11. Jadwal menuju demo

| Waktu | Kegiatan |
|---|---|
| Sampai 27 Desember 2026 | Uji coba dengan 3 sampai 5 pemula |
| 28 sampai 31 Desember 2026 | Memperbaiki temuan uji coba |
| 1 sampai 3 Januari 2027 | Latihan demo tanpa mengubah kode |
| 4 Januari 2027 | Demo MVP |

## 12. Kapan sebuah fitur dianggap selesai

- Semua syarat di bagian 6 terpenuhi.
- Layarnya punya tampilan memuat, tanpa internet, dan gagal.
- Perubahan XP dan nyawa dilakukan di server.
- Test server lulus dan `flutter analyze` bersih.
- Sudah dicoba di aplikasi Android.
- Dokumentasinya diperbarui.
