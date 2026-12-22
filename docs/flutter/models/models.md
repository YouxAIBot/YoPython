# models.dart

**Bentuk data materi dan soal**

Lokasi: `mobile/lib/models/models.dart`

Di aplikasi: Tidak terlihat langsung. Semua layar belajar memakai bentuk data dari file ini.

## Fungsinya

File ini mendefinisikan "wadah" untuk data belajar: tahap, unit, lesson, dan setiap jenis soal. Isinya hanya bentuk data. Tidak ada tampilan dan tidak ada panggilan ke server.

Kunci jawaban sengaja tidak ada di sini. Aplikasi baru menerima jawaban yang benar setelah pemain menjawab.

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `Track` | Tahap belajar, contoh Beginner 1 | Unit tidak bisa dikelompokkan per tahap |
| `Unit` | Satu unit beserta daftar lesson-nya | Home tidak punya judul unit |
| `SkipTestInfo` | Keterangan tes lompat: jumlah soal, waktu, batas lulus | Tombol "Lompat ke Unit" tidak bisa tampil |
| `Lesson` | Satu lesson, final, atau ujian | Home dan kuis tidak punya isi |
| `LessonStatus` | Status lesson: `done`, `current`, `open`, `locked` | Home tidak tahu lesson mana yang terkunci |
| `LessonIntro` | Isi kartu materi sebelum kuis | Kartu materi kosong |
| `Question` dan turunannya | Enam jenis soal | Layar kuis tidak tahu tampilan mana yang dipakai |
| `Solution` | Jawaban yang benar, datang dari server setelah menjawab | Jawaban benar tidak bisa ditampilkan |
| `AnswerCheck` | Hasil pemeriksaan satu jawaban | Panel hijau dan merah tidak punya isi |
| `ReviewItem` | Pembahasan satu soal di akhir tes | Pembahasan final tidak tampil |
| `AnswerResult` | Catatan soal yang sempat salah | Daftar "Sempat salah" di ringkasan kosong |

## Kode penting

### Status lesson

```dart
enum LessonStatus { done, current, open, locked }
```

**Gunanya.** Membatasi status lesson hanya empat kemungkinan. `done` selesai, `current` sedang giliran, `open` terbuka lewat tes lompat, `locked` terkunci.

**Kalau tidak ada.** Status harus ditulis sebagai teks biasa, dan salah ketik seperti "loked" tidak akan ketahuan sebelum aplikasi dijalankan.

### Semua jenis soal turunan dari satu induk

```dart
sealed class Question {
```

**Gunanya.** Kata `sealed` membuat Dart tahu semua jenis soal yang ada. Kalau ada jenis baru yang belum punya tampilan, analyzer langsung memberi error di `question_views.dart`.

**Kalau tidak ada.** Jenis soal baru bisa lolos tanpa tampilan dan baru ketahuan saat pemain membukanya.

## Mau mengubah sesuatu?

### Mengganti nama jenis soal yang dilihat pemain

Cari kode ini:

```dart
String get kindLabel => fix ? 'Perbaiki kode' : 'Tulis kode';
```

Ganti menjadi:

```dart
String get kindLabel => fix ? 'Betulkan kode' : 'Tulis kode';
```

**Hasilnya.** Tulisan kecil di atas soal berubah, contoh "Soal 3 dari 6 · Betulkan kode". Jenis lain punya `kindLabel` sendiri di class masing-masing.

### Mengganti nama "Final topik" dan "Ujian tahap"

Cari kode ini:

```dart
'exam' => 'Ujian tahap',
'final' => 'Final topik',
```

Ganti menjadi:

```dart
'exam' => 'Ujian tahap',
'final' => 'Final unit',
```

**Hasilnya.** Berubah di Home, kartu materi, dan tombol "Mulai ...", karena semuanya mengambil dari sini.

### Mengganti perkiraan lama lesson

Cari kode ini:

```dart
: (questions.length * 0.8).ceil();
```

Ganti menjadi:

```dart
: (questions.length * 1).ceil();
```

**Hasilnya.** Perkiraan di Home menjadi satu menit per soal. Ini hanya tulisan, waktu tes yang sebenarnya diatur server.

## Hati-hati

- Nama field di sini dipakai banyak layar. Kalau mengganti nama, pakai Rename Symbol (F2) di VS Code supaya semua tempat ikut berubah.
- Menambah jenis soal menyentuh banyak file. Daftarnya ada di tabel "Jenis soal" pada `docs/PETA-FITUR.md`.

## Terhubung dengan

- `models/api_models.dart` : mengubah JSON menjadi class di file ini
- `screens/lesson/question_views.dart` : memilih tampilan untuk setiap jenis soal
