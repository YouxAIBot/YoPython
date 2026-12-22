# fill_view.dart

**Soal Isi bagian kosong**

Lokasi: `mobile/lib/screens/lesson/fill_view.dart`

Di aplikasi: Kode dengan kotak kosong dan beberapa kata pilihan di bawahnya.

## Fungsinya

Pemain memilih satu kata, lalu kata itu langsung terlihat di dalam kotak kosong pada kode.

## Peta layar

| Yang terlihat di layar | Kodenya |
|---|---|
| Kode dengan kotak kosong | `CodeBlock` dengan `blank` |
| "Pilih jawaban untuk kotak kosong" | `Text` dengan `AppText.small` |
| Kata-kata pilihan | `Wrap` berisi `OptionTile` |

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `blank` | Isi kotak kosong | Kotak tetap kosong walaupun sudah memilih |
| `Wrap` | Menyusun pilihan menyamping dan turun kalau penuh | Pilihan keluar dari layar di HP kecil |

## Kode penting

### Mengisi kotak dengan pilihan

```dart
blank: selected == null ? null : widget.q.choices[selected!],
```

**Gunanya.** Kalau belum memilih, kotak kosong. Kalau sudah, kotak berisi kata yang dipilih.

**Kalau tidak ada.** Pemain harus membayangkan sendiri hasil kodenya.

## Mau mengubah sesuatu?

### Melebarkan kotak pilihan

Cari kode ini:

```dart
width: 104,
```

Ganti menjadi:

```dart
width: 140,
```

**Hasilnya.** Kotak pilihan lebih lebar, cocok kalau jawabannya panjang.

### Mengatur jarak antar pilihan

Cari kode ini:

```dart
spacing: 10,
runSpacing: 10,
```

Ganti menjadi:

```dart
spacing: 16,
runSpacing: 16,
```

**Hasilnya.** `spacing` mengatur jarak ke samping, `runSpacing` jarak ke bawah.

### Mengganti tulisan petunjuk

Cari kode ini:

```dart
const Text('Pilih jawaban untuk kotak kosong', style: AppText.small),
```

Ganti menjadi:

```dart
const Text('Kata mana yang tepat?', style: AppText.small),
```

**Hasilnya.** Petunjuk di atas pilihan berubah.

## Hati-hati

- Soal ini mendukung satu kotak kosong. Penandanya adalah `___` di kode soal, yang diatur lewat panel admin.

## Terhubung dengan

- `widgets/code_view.dart` : mengubah `___` menjadi kotak
- `screens/lesson/question_views.dart` : logika memilih
