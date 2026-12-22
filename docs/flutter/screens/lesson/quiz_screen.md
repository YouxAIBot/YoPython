# quiz_screen.dart

**Layar kuis**

Lokasi: `mobile/lib/screens/lesson/quiz_screen.dart`

Di aplikasi: Layar utama saat mengerjakan soal, untuk lesson, latihan ulang, final, ujian, dan tes lompat.

## Fungsinya

Mengatur jalannya satu sesi kuis dari soal pertama sampai terakhir. Layar ini mengirim jawaban ke server, menampilkan hasilnya, dan pindah ke soal berikutnya. Benar atau salah ditentukan server.

## Peta layar

| Yang terlihat di layar | Kodenya |
|---|---|
| Tombol silang | `IconButton` di `_topBar` |
| Progress bar | `ProgressTrack` di `_topBar` |
| Nyawa, waktu, atau label "Latihan" | Bagian kanan `_topBar` |
| "Soal 1 dari 6 · Tulis kode" | `Text` pertama di `_body` |
| Pertanyaan | `Text(q.prompt)` |
| Target output | `OutputBox` |
| Tempat menjawab | `buildQuestionView` |
| Tombol "Periksa" | `AppButton` |
| Panel hijau atau merah | `_FeedbackPanel` |
| Sisa waktu tes | `_TimerPill` |

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `QuizScreen.lesson`, `.practice`, `.skip` | Tiga cara membuka kuis | Setiap mode butuh layar sendiri |
| `queue`, `index` | Antrean soal dan posisi sekarang | Soal tidak bisa berganti |
| `_Phase` | Keadaan layar: memuat, menjawab, memeriksa, hasil, menutup | Tombol bisa ditekan di saat yang salah |
| `_start` | Meminta server memulai sesi | Soal tidak pernah tampil |
| `_startTimer` | Hitung mundur tes berwaktu | Waktu final tidak berjalan di layar |
| `_check` | Mengirim jawaban | Tombol Periksa tidak berfungsi |
| `_next` | Pindah soal atau selesai | Pemain berhenti di soal pertama |
| `_finish` | Menutup sesi dan membuka ringkasan | XP tidak tersimpan |
| `_confirmExit` | Bertanya sebelum keluar | Salah tekan membuat progres hilang |

## Urutan kerjanya

1. Server mengirim daftar soal tanpa kunci jawaban.
2. Pemain menjawab, lalu tombol Periksa menyala.
3. Jawaban dikirim. Server membalas benar atau salah beserta penjelasannya.
4. Di lesson biasa, soal yang salah ditaruh lagi di akhir antrean sebanyak satu kali.
5. Di tes berwaktu, hasil setiap soal disembunyikan sampai selesai.
6. Setelah soal terakhir, layar ringkasan terbuka.

## Kode penting

### Tombol Periksa menunggu jawaban

```dart
onPressed: (answer.ready && phase == _Phase.answering)
    ? _check
    : null,
```

**Gunanya.** Tombol menyala hanya kalau jawaban sudah lengkap dan tidak sedang memeriksa.

**Kalau tidak ada.** Pemain bisa mengirim jawaban kosong dan kehilangan nyawa.

### Mengulang soal yang salah

```dart
if (result.retryLater) queue.add(q); // muncul lagi di akhir sesi
```

**Gunanya.** Menambahkan soal yang salah ke akhir antrean.

**Kalau tidak ada.** Soal yang salah tidak diulang, dan pemain tidak sempat memperbaikinya.

### Kunci unik setiap soal

```dart
key: ValueKey('${q.id}-$index'),
```

**Gunanya.** Memberi tahu Flutter bahwa ini soal baru, jadi pilihan lama dibuang.

**Kalau tidak ada.** Jawaban soal sebelumnya masih terpilih di soal berikutnya.

## Mau mengubah sesuatu?

### Mengganti tulisan tombol "Periksa"

Cari kode ini:

```dart
_ => 'Periksa',
```

Ganti menjadi:

```dart
_ => 'Cek jawaban',
```

**Hasilnya.** Tombol di lesson dan latihan berubah. Tombol di tes diatur pada tulisan `'Simpan jawaban'`.

### Mengganti kata "Benar" dan "Belum tepat"

Cari kode ini:

```dart
correct ? 'Benar' : 'Belum tepat',
```

Ganti menjadi:

```dart
correct ? 'Mantap!' : 'Yah, belum tepat',
```

**Hasilnya.** Judul panel hijau dan merah berubah.

### Mengganti warna panel hasil

Cari kode ini:

```dart
color: correct ? AppColors.posSoft : AppColors.negSoft,
```

Ganti menjadi:

```dart
color: correct ? AppColors.posSoft : AppColors.soft,
```

**Hasilnya.** Panel salah menjadi biru muda. Warna tulisannya diatur di `final ink = ...` di atasnya.

### Mengatur kapan waktu menjadi merah

Cari kode ini:

```dart
final urgent = seconds <= 30;
```

Ganti menjadi:

```dart
final urgent = seconds <= 60;
```

**Hasilnya.** Sisa waktu menjadi merah saat tinggal satu menit.

### Mengatur jarak pertanyaan dan jawaban

Cari kode ini:

```dart
Text(q.prompt, style: AppText.h1),
const SizedBox(height: 16),
```

Ganti menjadi:

```dart
Text(q.prompt, style: AppText.h1),
const SizedBox(height: 24),
```

**Hasilnya.** Bagian di bawah pertanyaan turun lebih jauh.

### Mengganti pertanyaan saat keluar

Cari kode ini:

```dart
title: Text(isTest ? 'Keluar dari tes?' : 'Keluar dari lesson?'),
```

Ganti menjadi:

```dart
title: Text(isTest ? 'Keluar dari tes?' : 'Yakin mau berhenti?'),
```

**Hasilnya.** Judul kotak pertanyaan di lesson berubah.

## Hati-hati

- File ini paling berpengaruh di aplikasi. Setelah mengubahnya, coba satu lesson, satu final, dan latihan ulang.
- Jangan memindahkan penilaian ke aplikasi. Kunci jawaban di dalam aplikasi bisa dibongkar.
- `Timer` harus dimatikan di `dispose`. Kalau tidak, waktu terus berjalan setelah layar ditutup.

## Terhubung dengan

- `screens/lesson/question_views.dart` : tampilan setiap jenis soal
- `screens/lesson/summary_screen.dart` : layar setelah selesai
- `screens/lesson/no_hearts_screen.dart` : saat nyawa habis
