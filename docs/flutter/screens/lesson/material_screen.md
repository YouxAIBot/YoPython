# material_screen.dart

**Kartu materi**

Lokasi: `mobile/lib/screens/lesson/material_screen.dart`

Di aplikasi: Penjelasan singkat dan contoh kode sebelum kuis dimulai.

## Fungsinya

Setiap lesson dibuka dengan layar ini. Isinya judul, penjelasan, contoh kode, dan outputnya. Untuk final dan ujian, ada kartu tambahan berisi jumlah soal, waktu, dan batas lulus.

## Peta layar

| Yang terlihat di layar | Kodenya |
|---|---|
| Tombol silang dan nama lesson | `Row` paling atas |
| Judul materi | `Text(intro.heading)` |
| Penjelasan | `Text(intro.body)` |
| Contoh kode dan output | `CodeBlock` dan `OutputBox` |
| Kartu kuning keterangan final | `CardBox` dengan `AppColors.amber` |
| Tombol "Mulai kuis" | `AppButton` |

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `lesson` | Lesson yang dibuka, dikirim dari Home | Layar tidak tahu materi mana yang ditampilkan |
| `lesson.isTimed` | Penanda final atau ujian | Pemain tidak tahu tesnya berwaktu |

## Kode penting

### Kuis menggantikan kartu materi

```dart
onPressed: () => Navigator.of(context).pushReplacement(
```

**Gunanya.** `pushReplacement` menukar layar ini dengan layar kuis.

**Kalau tidak ada.** Setelah kuis selesai, tombol kembali membuka kartu materi lagi, bukan Home.

## Mau mengubah sesuatu?

### Mengganti ukuran judul

Cari kode ini:

```dart
Text(intro.heading, style: AppText.h1.copyWith(fontSize: 26)),
```

Ganti menjadi:

```dart
Text(intro.heading, style: AppText.h1.copyWith(fontSize: 30)),
```

**Hasilnya.** Judul materi membesar hanya di layar ini.

### Mengganti tulisan tombol

Cari kode ini:

```dart
: 'Mulai kuis',
```

Ganti menjadi:

```dart
: 'Aku siap!',
```

**Hasilnya.** Tombol di lesson biasa berubah.

### Mengatur jarak antar bagian

Cari kode ini:

```dart
Text(intro.heading, style: AppText.h1.copyWith(fontSize: 26)),
const SizedBox(height: 18),
```

Ganti menjadi:

```dart
Text(intro.heading, style: AppText.h1.copyWith(fontSize: 26)),
const SizedBox(height: 28),
```

**Hasilnya.** Penjelasan turun lebih jauh dari judul.

## Hati-hati

- Isi penjelasan dan contoh kode diubah lewat panel admin, bukan di file ini.

## Terhubung dengan

- `screens/home/home_screen.dart` : layar yang membukanya
- `screens/lesson/quiz_screen.dart` : layar berikutnya
