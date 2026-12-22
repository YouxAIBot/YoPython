# Business Requirements Document (BRD)

**YoPython: aplikasi belajar Python dasar berbasis kuis dan gamifikasi**

| | |
|---|---|
| Penyusun | Firaas Ferdinal |
| Versi | 2.0, 22 Desember 2026 |
| Target terdekat | Demo MVP, 4 Januari 2027 |

Dokumen ini menjelaskan kebutuhan bisnis dan semua persyaratan yang **sudah ada** di aplikasi. Hal yang belum dibuat hanya ditulis di bagian 8.

## 1. Ringkasan

### 1.1 Latar belakang

Belajar pemrograman bagi pemula sering berhenti di tengah jalan. Penyebabnya materi terlalu teoretis, tidak ada latihan langsung, sulit menjaga konsistensi, dan pesan error Python terasa menakutkan.

YoPython membawa cara belajar singkat dan bergamifikasi ke Python dasar: lesson beberapa menit, kuis interaktif, dan penjelasan untuk setiap jawaban yang salah.

### 1.2 Visi

Menjadi aplikasi paling ramah bagi pemula Indonesia untuk mulai belajar Python, dengan pengalaman yang singkat, menyenangkan, dan membangun kebiasaan harian.

### 1.3 Alasan memilih gamifikasi tanpa AI

| Alasan | Penjelasan |
|---|---|
| Biaya | Tidak ada biaya per permintaan, jadi biaya server rendah dan mudah diperkirakan |
| Konsistensi materi | Penjelasan ditulis tim materi, jadi seragam dan sesuai tingkat pemula |
| Privasi | Data pemain tidak dikirim ke layanan AI pihak ketiga |
| Kesederhanaan | Lebih sedikit hal yang bisa rusak |
| Fokus retensi | Motivasi dibangun lewat streak, nyawa, XP, dan peringkat |

### 1.4 Target pengguna

- Pelajar SMA/SMK dan mahasiswa yang ingin mengenal Python.
- Pekerja yang ingin pindah karier atau menambah keterampilan dasar.
- Siapa pun yang belum pernah menulis kode.
- Orang yang sudah mengenal Python dan ingin langsung ke materi lanjutan lewat tes lompat.

## 2. Tujuan bisnis

| Kode | Tujuan | Ukuran |
|---|---|---|
| G1 | Pemula bisa menyelesaikan jalur Python dasar yang bertahap | Pemain baru menamatkan lesson pertama kurang dari 5 menit setelah mendaftar |
| G2 | Pemain kembali belajar setiap hari | Streak dan peringkat mingguan bekerja |
| G3 | Tim materi mengelola soal tanpa bantuan developer | Semua materi bisa dibuat dan diperbaiki lewat panel admin |
| G4 | Data jawaban dipakai untuk memperbaiki materi | Setiap jawaban dan lama pengerjaannya tercatat |

## 3. Ruang lingkup

### 3.1 Yang dikerjakan

- Aplikasi Android untuk pemain, dibuat dengan Flutter.
- Panel admin Laravel Filament di alamat `/admin`.
- API Laravel dan database MariaDB yang berjalan di Docker.
- 12 unit materi dalam dua tahap, 103 lesson, dan 713 soal.
- Enam jenis soal: Prediksi output, Isi bagian kosong, Susun kode, Temukan bug, Tulis kode, dan Perbaiki kode.
- Gamifikasi: nyawa, XP, streak, divisi, dan peringkat mingguan.
- Final berwaktu di setiap unit, ujian di setiap tahap, dan tes lompat unit.

### 3.2 Yang tidak dikerjakan

- AI assistant atau penjelasan otomatis dari AI.
- Obrolan antar pemain, pembayaran, dan langganan.
- Bahasa pemrograman selain Python.
- iOS dan penerbitan di Play Store atau App Store.

### 3.3 Asumsi

- Pemain memiliki koneksi internet saat belajar.
- Pemain memiliki email aktif untuk menerima kode verifikasi.
- Tim materi menyiapkan soal, kunci, dan penjelasan. Setiap kunci diperiksa dengan menjalankannya di Python sebelum diterbitkan.

## 4. Persyaratan aplikasi pemain

### 4.1 Akun

| Kode | Persyaratan |
|---|---|
| FR-U-01 | Pemain baru melihat layar sambutan yang menjelaskan aplikasi, dengan contoh bentuk soal |
| FR-U-03 | Pemain mendaftar dengan nama panggilan, email, dan kata sandi |
| FR-U-04 | Email tidak boleh sudah terdaftar dan domainnya harus bisa menerima email. Kata sandi minimal 8 karakter |
| FR-U-05 | Pemain bisa masuk, keluar, dan mengganti kata sandi lewat kode dari email |
| FR-U-06 | Akun dibuat setelah pemain memasukkan kode 6 angka dari email. Setelah itu Home langsung terbuka |
| FR-U-07 | Kode bisa dikirim ulang setelah 60 detik dan berlaku 15 menit |

### 4.2 Home

| Kode | Persyaratan |
|---|---|
| FR-U-10 | Peta belajar berbentuk jalur ke bawah, dikelompokkan per tahap dan per unit |
| FR-U-11 | Setiap lesson punya status: selesai, sedang giliran, terbuka, atau terkunci |
| FR-U-12 | Lesson terbuka setelah lesson sebelumnya selesai, atau setelah lulus tes lompat |
| FR-U-13 | Bagian atas menampilkan streak, sisa nyawa, dan total XP |
| FR-U-14 | Lesson yang sedang giliran menampilkan judul, jumlah soal, perkiraan waktu, dan tombol mulai |
| FR-U-15 | Saat nyawa habis, lesson tetap terlihat dan pemain diarahkan ke layar pemulihan nyawa |
| FR-U-16 | Setiap unit yang terkunci punya tombol lompat ke unit tersebut |

### 4.3 Kuis

| Kode | Persyaratan |
|---|---|
| FR-U-20 | Menampilkan progress bar, sisa nyawa, dan tombol keluar yang bertanya dulu |
| FR-U-21 | **Susun kode:** pemain mengetuk baris kode sesuai urutan. Boleh ada baris pengecoh |
| FR-U-22 | **Isi bagian kosong:** pemain memilih kata untuk satu kotak kosong di kode |
| FR-U-23 | **Temukan bug:** pemain menunjuk baris yang salah, lalu memilih perbaikannya |
| FR-U-24 | **Prediksi output:** pemain memilih apa yang dicetak kode |
| FR-U-34 | **Tulis kode:** pemain mengetik kode sampai hasilnya sama dengan target output |
| FR-U-35 | **Perbaiki kode:** pemain membetulkan kode yang salah di editor |
| FR-U-36 | Target output tampil di bawah pertanyaan, di atas tempat menjawab |
| FR-U-28 | Setelah menjawab, pemain langsung melihat benar atau salah |
| FR-U-29 | Jawaban salah mengurangi 1 nyawa dan menampilkan penjelasan serta jawaban yang benar |
| FR-U-30 | Soal yang salah muncul sekali lagi di akhir lesson |
| FR-U-31 | Saat nyawa habis di tengah lesson, sesi berhenti dan XP yang sudah didapat tetap tersimpan |
| FR-U-32 | Setelah selesai, ringkasan menampilkan XP, akurasi, waktu, dan streak |
| FR-U-33 | Setiap jawaban dicatat beserta benar atau salahnya dan lama pengerjaannya |

### 4.4 Penilaian Tulis kode dan Perbaiki kode

| Kode | Persyaratan |
|---|---|
| FR-U-70 | Kode dinilai benar kalau hasilnya sama dengan target output dan instruksi soal diikuti |
| FR-U-71 | Panjang kode dan cara menulisnya bebas. Spasi, jenis tanda kutip, dan komentar tidak berpengaruh |
| FR-U-72 | Variabel atau fungsi yang diminta soal harus ada dan benar-benar dipakai |
| FR-U-73 | Cara yang disebut soal, contoh "memakai for", wajib dipakai |
| FR-U-74 | Kode salah mendapat penjelasan yang menyebut kesalahannya, contoh kutip belum ditutup |

### 4.5 Materi dan latihan

| Kode | Persyaratan |
|---|---|
| FR-U-40 | Setiap lesson diawali kartu materi berisi penjelasan singkat, contoh kode, dan outputnya |
| FR-U-41 | Kode ditampilkan dengan huruf khusus kode dan warna sintaks |
| FR-U-42 | Lesson yang sudah selesai bisa diulang tanpa mengurangi nyawa, dengan XP lebih kecil |
| FR-U-43 | Soal yang pernah salah bisa dilatih ulang tanpa nyawa |

### 4.6 Tes berwaktu

| Kode | Persyaratan |
|---|---|
| FR-U-45 | Setiap unit ditutup final, dan setiap tahap ditutup ujian |
| FR-U-46 | Tes berwaktu tidak memakai nyawa. Waktu dihitung oleh server |
| FR-U-47 | Batas lulus 80%. Hasil dan pembahasan dibuka setelah tes selesai |
| FR-U-48 | Tes lompat berisi soal acak dari semua unit sebelum unit tujuan |
| FR-U-49 | Lulus tes lompat membuka unit tujuan dan semua unit sebelumnya, tanpa memberi XP |

### 4.7 Peringkat dan profil

| Kode | Persyaratan |
|---|---|
| FR-U-50 | Peringkat mingguan berdasarkan XP minggu berjalan |
| FR-U-51 | Divisi pemain ditentukan dari total XP: Perunggu, Perak, Emas, Berlian |
| FR-U-52 | Posisi pemain disorot, dan sisa waktu sampai Senin 00.00 WIB ditampilkan |
| FR-U-54 | Peringkat hanya menampilkan nama dan huruf depannya, bukan data pribadi lain |
| FR-U-60 | Profil menampilkan keaktifan 14 hari terakhir |
| FR-U-62 | Profil menampilkan total XP, streak, streak terbaik, jumlah lesson selesai, dan akurasi |
| FR-U-64 | Suara bisa dinyalakan dan dimatikan |

## 5. Persyaratan panel admin

### 5.1 Pemain

| Kode | Persyaratan |
|---|---|
| FR-A-10 | Daftar pemain bisa dicari, diurutkan, dan disaring menurut status akun |
| FR-A-11 | Admin bisa mengatur ulang streak seorang pemain |
| FR-A-12 | Admin bisa mengisi penuh nyawa seorang pemain |
| FR-A-13 | Admin bisa menonaktifkan dan mengaktifkan akun. Akun nonaktif langsung keluar dari aplikasi |
| FR-A-15 | Setiap tindakan ke pemain dicatat di log server |

### 5.2 Materi

| Kode | Persyaratan |
|---|---|
| FR-A-20 | Admin mengelola tahap dan unit |
| FR-A-21 | Admin mengelola lesson di dalam unit, termasuk final dan ujian |
| FR-A-22 | Urutan lesson dan soal bisa digeser. Urutan unit diatur lewat nomornya |
| FR-A-23 | Materi berstatus draft tidak tampil di aplikasi |
| FR-A-24 | Materi yang sudah diedit admin tidak ditimpa saat data awal dipasang ulang |

### 5.3 Soal

| Kode | Persyaratan |
|---|---|
| FR-A-30 | Formulir menyesuaikan jenis soal. Admin tidak menulis JSON |
| FR-A-32 | Penjelasan salah bisa ditulis untuk setiap pilihan jawaban |
| FR-A-33 | Admin bisa melihat pratinjau soal, kunci, dan penjelasannya |
| FR-A-34 | Isian wajib diperiksa sebelum soal disimpan |
| FR-A-35 | Status soal: Draft, Siap Ditinjau, Terbit |

### 5.4 Akun admin

| Kode | Persyaratan |
|---|---|
| FR-A-50 | Panel admin punya login sendiri dan hak akses menurut peran |
| FR-A-51 | Pemain tidak bisa masuk ke panel admin |

## 6. Aturan gamifikasi

Semua angka diatur di `backend/config/yopython.php` dan dihitung oleh server.

### 6.1 Nyawa

| Aturan | Nilai |
|---|---|
| Nyawa maksimal | 5 |
| Pemulihan | 1 nyawa setiap 5 menit |
| Berkurang | 1 untuk setiap jawaban salah di lesson yang belum selesai |
| Bonus | 1 nyawa setelah menyelesaikan latihan ulang |

### 6.2 XP

| Kejadian | XP |
|---|---|
| Soal benar pertama kali | 10 |
| Soal yang pernah benar, soal ulangan, dan latihan | 5 |
| Semua soal lesson benar | tambahan 5 |
| Lulus final pertama kali | 30 |
| Lulus final dengan sisa waktu minimal 25% | tambahan 10 |
| Lulus ujian tahap pertama kali | 80 |
| Lulus lagi final atau ujian | 5 |
| Tes lompat | 0 |

### 6.3 Streak, divisi, dan peringkat

| Aturan | Nilai |
|---|---|
| Streak bertambah | Menamatkan minimal 1 lesson atau lulus final pada hari itu |
| Streak kembali ke awal | Satu hari terlewat |
| Divisi | Perunggu mulai 0 XP, Perak 500, Emas 1.500, Berlian 3.000 |
| Peringkat dimulai ulang | Senin 00.00 WIB |

### 6.4 Tes berwaktu

| Tes | Jumlah soal | Waktu | Lulus |
|---|---|---|---|
| Final Unit 1 sampai 6 | 10 sampai 12 | 5 sampai 6 menit | 80% |
| Final Unit 7 sampai 12 | 10 sampai 12 | 6 sampai 8 menit | 80% |
| Ujian Beginner 1 | 20 | 12 menit | 80% |
| Ujian Beginner 2 | 20 | 15 menit | 80% |
| Tes lompat | 5 per unit sebelumnya, minimal 10 | 45 detik per soal | 80% |

Waktu dan batas lulus setiap final dan ujian bisa diubah lewat panel admin.

## 7. Persyaratan non-fungsional

### 7.1 Keamanan

| Kode | Persyaratan |
|---|---|
| NFR-10 | Setiap permintaan data pemain memakai token login yang berlaku 30 hari |
| NFR-11 | Kata sandi disimpan dalam bentuk teracak (hash) |
| NFR-12 | Login terkunci 15 menit setelah 5 kali gagal. Pendaftaran, kode email, dan pengiriman jawaban dibatasi jumlahnya |
| NFR-13 | Penilaian, XP, nyawa, dan waktu dihitung di server. Kunci jawaban baru dikirim setelah pemain menjawab |
| NFR-14 | Panel admin memakai peran dan izin |
| NFR-15 | Kode pemain tidak pernah dijalankan. Hasilnya dihitung penerjemah kecil di server yang dibatasi langkah dan ukuran datanya |
| NFR-21 | Kata sandi database dan email hanya disimpan di `.env` pada server, tidak di repositori |

### 7.2 Kinerja dan tampilan

| Kode | Persyaratan |
|---|---|
| NFR-02 | Semua soal dimuat di awal sesi supaya perpindahan soal terasa langsung |
| NFR-04 | Target waktu jawab API rata-rata paling lama 500 ms |
| NFR-30 | Tampilan nyaman di layar HP mulai lebar 360 |
| NFR-35 | Setiap layar punya tampilan memuat, tanpa internet, dan gagal |

### 7.3 Infrastruktur

| Layanan | Tugas |
|---|---|
| nginx | Menerima permintaan dari aplikasi dan browser |
| php | Menjalankan Laravel dan Filament |
| MariaDB | Menyimpan data |
| Mailpit | Menampung email saat pengembangan. Email asli dikirim lewat Gmail |

### 7.4 Data yang disimpan

| Tabel | Isi |
|---|---|
| `users` | Akun, XP, nyawa, dan streak |
| `tracks`, `units`, `lessons`, `questions` | Materi, soal, kunci, dan penjelasan |
| `quiz_attempts` | Setiap sesi kuis |
| `quiz_answers` | Setiap jawaban, benar atau salahnya, dan lamanya |
| `lesson_progress` | Lesson yang sudah selesai dan nilai terbaik |
| `daily_activities` | XP dan jumlah lesson per hari |
| `wrong_answers` | Soal yang perlu dilatih ulang |
| `skipped_units` | Unit yang terbuka lewat tes lompat |

Penjelasan lengkap API dan tabel ada di `docs/API-DAN-DATA.md`.

## 8. Yang belum dibuat

### 8.1 Wajib sebelum dibuka untuk umum

- HTTPS dan mode debug server dimatikan.
- Penyimpanan token login yang terenkripsi di HP.
- Cadangan database otomatis setiap hari.
- Fitur hapus akun.

### 8.2 Pengembangan berikutnya

- Lencana pencapaian.
- Dashboard admin: pemain aktif, soal tersulit, dan titik pemain berhenti.
- Ubah nama dan kata sandi dari Profil.
- Naik dan turun divisi di akhir minggu.
- Kuis harian cepat.

## 9. Risiko

| Risiko | Dampak | Penanganan |
|---|---|---|
| Soal terlalu sulit | Pemula menyerah | Materi bertahap, soal tidak memakai materi unit berikutnya, uji coba dengan pemula sebelum demo |
| Jawaban benar tetapi ditolak | Pemain merasa dicurangi | Kode dinilai dari hasil dan instruksinya, bukan dari tulisannya |
| Pemain menebak | XP tidak mencerminkan kemampuan | Penjelasan di setiap jawaban salah, soal salah diulang, tersedia soal mengetik |
| Pemain lulus tes lompat karena hafal | Melewati materi yang belum dipahami | Soal diacak setiap percobaan, dan pembahasan hanya untuk soal yang dijawab |
| Kecurangan XP | Peringkat tidak adil | Semua perhitungan di server, kunci tidak dikirim lebih dulu, jumlah permintaan dibatasi |
| Nyawa terlalu ketat | Pemain berhenti | Pulih setiap 5 menit, dan tersedia latihan tanpa nyawa |
| Email kode tidak sampai | Pemain gagal mendaftar | Kirim ulang kode, petunjuk memeriksa spam, dan pesan kalau pengiriman gagal |
| Data hilang | Progres pemain hilang | Cadangan otomatis, wajib ada sebelum dibuka untuk umum |
