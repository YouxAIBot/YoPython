# summary_screen.dart

**Ringkasan hasil**

Lokasi: `mobile/lib/screens/lesson/summary_screen.dart`

Di aplikasi: Layar setelah kuis selesai: judul hasil, XP, akurasi, waktu, streak, dan pembahasan.

## Fungsinya

Menampilkan hasil satu sesi. Isinya menyesuaikan: lesson biasa menampilkan soal yang sempat salah, tes berwaktu menampilkan lulus atau belum beserta pembahasannya, dan tes lompat menjelaskan unit yang terbuka.

## Peta layar

| Yang terlihat di layar | Kodenya |
|---|---|
| "Sempurna!", "Lulus!", "Belum lulus" | `title` |
| Nama lesson dan jumlah benar | `subtitle` |
| XP, akurasi, waktu, streak | `CardBox` berisi `row` dan `kv` |
| "Pembahasan" | `_ReviewCard`, hanya di tes berwaktu |
| "Sempat salah" | `CardBox` dari daftar `wrong` |
| "Coba lagi" dan "Kembali ke Home" | `AppButton` |

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `lesson`, `skipTo` | Lesson yang dikerjakan atau unit tujuan tes lompat | Judul ringkasan kosong |
| `result` | Hasil dari server | Tidak ada angka yang bisa ditampilkan |
| `wrong` | Soal yang salah di percobaan pertama | Bagian "Sempat salah" tidak tampil |
| `_ReviewCard` | Pembahasan satu soal | Pemain tidak tahu letak salahnya di final |
| `_answer` | Mengubah jawaban benar menjadi teks | "Jawaban yang benar" kosong |

## Kode penting

### Judul mengikuti hasil

```dart
: (result.perfect ? 'Sempurna!' : 'Lesson selesai');
```

**Gunanya.** "Sempurna!" tampil kalau semua soal benar di percobaan pertama.

**Kalau tidak ada.** Pemain yang tidak pernah salah mendapat judul yang sama dengan yang lain.

### Tombol "Coba lagi" hanya saat belum lulus

```dart
if (result.passed == false) ...[
  AppButton(
    'Coba lagi',
```

**Gunanya.** `passed` bernilai `false` hanya kalau tesnya belum lulus. Di lesson biasa nilainya kosong.

**Kalau tidak ada.** Tombol "Coba lagi" muncul juga setelah lulus.

## Mau mengubah sesuatu?

### Mengganti judul hasil

Cari kode ini:

```dart
? (result.passed! ? 'Lulus!' : 'Belum lulus')
```

Ganti menjadi:

```dart
? (result.passed! ? 'Hore, kamu lulus!' : 'Sedikit lagi!')
```

**Hasilnya.** Judul setelah final, ujian, dan tes lompat berubah.

### Mengganti ukuran judul

Cari kode ini:

```dart
fontSize: 32,
```

Ganti menjadi:

```dart
fontSize: 40,
```

**Hasilnya.** Judul hasil membesar.

### Mengganti nama baris

Cari kode ini:

```dart
kv('Akurasi', '$acc%'),
```

Ganti menjadi:

```dart
kv('Jawaban benar', '$acc%'),
```

**Hasilnya.** Tulisan di kiri berubah, angkanya tetap.

### Mengatur jarak di dalam baris

Cari kode ini:

```dart
padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
```

Ganti menjadi:

```dart
padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 20),
```

**Hasilnya.** Baris XP, akurasi, waktu, dan streak lebih tinggi.

### Mengganti warna garis pembahasan

Cari kode ini:

```dart
borderColor: ok ? AppColors.pos : AppColors.neg,
```

Ganti menjadi:

```dart
borderColor: ok ? AppColors.pos : AppColors.amber,
```

**Hasilnya.** Kartu soal yang salah bergaris kuning.

## Hati-hati

- Jangan menghitung XP di sini. Angkanya harus sama dengan yang tersimpan di server.

## Terhubung dengan

- `screens/lesson/quiz_screen.dart` : mengirim hasil ke layar ini
- `widgets/motion.dart` : animasi judul dan angka XP
