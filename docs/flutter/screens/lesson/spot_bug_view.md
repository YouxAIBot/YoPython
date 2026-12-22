# spot_bug_view.dart

**Soal Temukan bug**

Lokasi: `mobile/lib/screens/lesson/spot_bug_view.dart`

Di aplikasi: Kode yang salah. Pemain mengetuk baris bermasalah, lalu memilih perbaikannya.

## Fungsinya

Soal ini punya dua langkah dan keduanya harus benar. Langkah pertama menunjuk baris yang salah, langkah kedua memilih perbaikan.

## Peta layar

| Yang terlihat di layar | Kodenya |
|---|---|
| "Langkah 1: ketuk baris yang salah" | `Text` paling atas |
| Kode bernomor yang bisa diketuk | `Container` gelap berisi `InkWell` |
| Pilihan perbaikan | `options()` |

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `line` | Baris yang diketuk, dihitung dari 0 | Langkah pertama tidak tercatat |
| `emit` | Melapor setelah dua langkah selesai | Periksa menyala terlalu cepat |
| `_tapLine` | Menandai baris | Baris tidak bisa dipilih |
| `_lineStyle` | Warna setiap baris | Baris yang dipilih tidak terlihat bedanya |

## Kode penting

### Dua langkah harus lengkap

```dart
ready: selected != null && line != null,
```

**Gunanya.** Tombol Periksa menyala setelah baris dan perbaikannya sama-sama dipilih.

**Kalau tidak ada.** Pemain bisa mengirim perbaikan tanpa menunjuk barisnya, dan pasti dinilai salah.

## Mau mengubah sesuatu?

### Mengganti tulisan langkah

Cari kode ini:

```dart
? 'Langkah 1: ketuk baris yang salah'
: 'Langkah 2: pilih perbaikannya',
```

Ganti menjadi:

```dart
? 'Baris mana yang bikin error?'
: 'Langkah 2: pilih perbaikannya',
```

**Hasilnya.** Petunjuk sebelum memilih baris berubah.

### Mengganti warna baris yang dipilih

Cari kode ini:

```dart
return (bg: AppColors.soft, border: AppColors.accent, ink: AppColors.ink);
```

Ganti menjadi:

```dart
return (bg: Color(0xFFFFF3D6), border: AppColors.amber, ink: AppColors.ink);
```

**Hasilnya.** Baris yang dipilih menjadi kuning. Urutannya: latar, garis, tulisan.

### Meninggikan setiap baris

Cari kode ini:

```dart
constraints: const BoxConstraints(minHeight: 46),
```

Ganti menjadi:

```dart
constraints: const BoxConstraints(minHeight: 54),
```

**Hasilnya.** Baris lebih tinggi dan lebih mudah diketuk.

## Hati-hati

- Nomor yang tampil mulai dari 1, sedangkan nilai `line` mulai dari 0. Jangan samakan keduanya.

## Terhubung dengan

- `screens/lesson/question_views.dart` : logika pilihan perbaikan
- `widgets/code_view.dart` : pewarnaan kode
