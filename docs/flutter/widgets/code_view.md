# code_view.dart

**Kotak kode dan kotak output**

Lokasi: `mobile/lib/widgets/code_view.dart`

Di aplikasi: Kotak gelap berisi kode Python, dan kotak hijau berisi output atau target output.

## Fungsinya

Menampilkan kode Python dengan warna seperti di editor. Pewarnaannya hanya tampilan. Kode di dalamnya tidak dijalankan.

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `_token` | Pola untuk mengenali komentar, teks, angka, dan kata kunci | Semua kode berwarna sama |
| `highlightPython` | Memberi warna pada satu baris kode | Semua kode berwarna sama |
| `codeStyle` | Huruf dan jarak baris kode | Kode memakai huruf biasa dan sulit dibaca |
| `CodeBlock` | Kotak gelap berisi kode, termasuk kotak kosong `___` | Soal tidak menampilkan kode |
| `OutputBox` | Kotak hijau untuk output | Target output tidak tampil |

## Kode penting

### Kode panjang bisa digeser

```dart
child: SingleChildScrollView(
  scrollDirection: Axis.horizontal,
```

**Gunanya.** Baris kode yang panjang bisa digeser ke samping.

**Kalau tidak ada.** Kode panjang terpotong di tepi layar dan muncul garis kuning hitam tanda isi terlalu lebar.

### Kotak kosong pada soal isian

```dart
if (!l.contains('___')) {
```

**Gunanya.** Tiga garis bawah di kode diganti menjadi kotak kosong yang terisi saat pemain memilih jawaban.

**Kalau tidak ada.** Pemain melihat tulisan `___` biasa, bukan kotak isian.

## Mau mengubah sesuatu?

### Mengganti ukuran huruf kode

Cari kode ini:

```dart
const CodeBlock(this.lines, {super.key, this.blank, this.fontSize = 15});
```

Ganti menjadi:

```dart
const CodeBlock(this.lines, {super.key, this.blank, this.fontSize = 17});
```

**Hasilnya.** Kode di soal dan kartu materi membesar.

### Mengatur jarak antar baris kode

Cari kode ini:

```dart
height: 1.9,
```

Ganti menjadi:

```dart
height: 1.6,
```

**Hasilnya.** Baris kode lebih rapat, jadi lebih banyak baris yang muat di layar.

### Menambah kata kunci yang diwarnai

Cari kode ini:

```dart
|float|True|False|
```

Ganti menjadi:

```dart
|float|list|dict|True|False|
```

**Hasilnya.** Kata `list` dan `dict` ikut berwarna. Setiap kata dipisah garis tegak `|`.

### Mengganti warna kotak output

Cari kode ini:

```dart
color: AppColors.posSoft,
borderRadius: BorderRadius.circular(AppTheme.radius),
```

Ganti menjadi:

```dart
color: AppColors.soft,
borderRadius: BorderRadius.circular(AppTheme.radius),
```

**Hasilnya.** Kotak output dan target output menjadi biru muda.

## Hati-hati

- Pola di `_token` mudah rusak. Tambahkan kata saja, jangan mengubah tanda kurung atau tanda bacanya.

## Terhubung dengan

- `screens/lesson/quiz_screen.dart` : menampilkan target output di bawah pertanyaan
- `screens/lesson/material_screen.dart` : contoh kode dan output di kartu materi
