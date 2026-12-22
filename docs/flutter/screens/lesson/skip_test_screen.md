# skip_test_screen.dart

**Penjelasan tes lompat**

Lokasi: `mobile/lib/screens/lesson/skip_test_screen.dart`

Di aplikasi: Layar sebelum tes lompat ke unit yang masih terkunci.

## Fungsinya

Menjelaskan aturan tes lompat sebelum dimulai: jumlah soal, waktu, batas lulus, nyawa, dan XP. Semua angkanya datang dari server.

## Peta layar

| Yang terlihat di layar | Kodenya |
|---|---|
| Judul "Lompat ke Unit 11: ..." | `Text` dengan `fontSize: 26` |
| Lima aturan berikon | Daftar `rules` |
| "Benar/salah baru tampil di akhir..." | `Text` dengan `AppText.small` |
| Tombol "Mulai tes" | `AppButton` |

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `unit` | Unit yang dituju | Tes tidak tahu tujuannya |
| `test` | Jumlah soal, waktu, dan batas lulus | Pemain tidak tahu aturan tesnya |
| `rules` | Pasangan ikon dan kalimat | Kartu aturan kosong |

## Kode penting

### Angka dari server

```dart
'${test.questions} soal acak dari ${test.coverage}',
```

**Gunanya.** Jumlah soal mengikuti unit yang dituju, contoh 50 soal untuk Unit 11.

**Kalau tidak ada.** Kalau ditulis langsung sebagai angka, tulisannya salah untuk unit lain.

## Mau mengubah sesuatu?

### Mengganti kalimat ajakan

Cari kode ini:

```dart
'Sudah paham materi sebelumnya? Kalau lulus, Unit ${unit.number} dan semua unit sebelumnya langsung terbuka.',
```

Ganti menjadi:

```dart
'Merasa sudah jago? Kalau lulus, Unit ${unit.number} dan semua unit sebelumnya langsung terbuka.',
```

**Hasilnya.** Kalimat di bawah judul berubah.

### Mengganti ikon aturan

Cari kode ini:

```dart
(Icons.timer_outlined, 'Waktu ${test.minutes} menit'),
```

Ganti menjadi:

```dart
(Icons.hourglass_bottom, 'Waktu ${test.minutes} menit'),
```

**Hasilnya.** Ikon jam menjadi jam pasir.

### Mengatur jarak antar aturan

Cari kode ini:

```dart
padding: const EdgeInsets.symmetric(vertical: 8),
```

Ganti menjadi:

```dart
padding: const EdgeInsets.symmetric(vertical: 12),
```

**Hasilnya.** Kelima aturan lebih renggang.

## Hati-hati

- Jumlah soal, waktu, dan batas lulus diubah di `backend/config/yopython.php`, bagian `skip_...`.

## Terhubung dengan

- `screens/home/home_screen.dart` : tombol "Lompat ke Unit"
- `screens/lesson/quiz_screen.dart` : `QuizScreen.skip`
