# app_theme.dart

**Warna, huruf, dan gaya teks**

Lokasi: `mobile/lib/theme/app_theme.dart`

Di aplikasi: Berpengaruh ke seluruh aplikasi. Mengganti satu warna di sini mengubah semua layar.

## Fungsinya

Semua warna dan ukuran huruf dikumpulkan di satu file. Layar tidak menulis kode warna sendiri, tetapi memakai nama seperti `AppColors.accent`. Karena itu mengganti tampilan cukup dilakukan di sini.

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `AppColors` | Daftar warna | Setiap layar harus menulis kode warnanya sendiri dan hasilnya tidak seragam |
| `AppTheme` | Lengkungan sudut, nama huruf, dan tema dasar | Aplikasi memakai tampilan bawaan Flutter |
| `AppText` | Gaya teks: judul, isi, tulisan kecil, dan kode | Ukuran teks berbeda-beda di setiap layar |

## Daftar cepat

| Nama warna | Dipakai untuk |
|---|---|
| `accent` | Warna utama: tombol, progress, lesson selesai |
| `ground` | Latar belakang layar |
| `surface` | Latar kartu |
| `text`, `muted` | Tulisan utama dan tulisan redup |
| `pos`, `posSoft`, `posInk` | Hijau untuk benar: garis, latar, tulisan |
| `neg`, `negSoft`, `negInk` | Merah untuk salah dan nyawa |
| `amber` | Streak |
| `ink` | Latar layar pembuka dan sambutan |
| `code`, `codeInk` | Latar dan tulisan blok kode |
| `codeKeyword`, `codeNumber`, `codeString`, `codeComment` | Warna-warni di dalam blok kode |

## Kode penting

### Cara membaca kode warna

```dart
static const accent = Color(0xFF1B6C80); // warna utama
```

**Gunanya.** `0xFF` berarti warna penuh tidak tembus pandang. Enam huruf sesudahnya sama dengan kode warna di Figma atau CSS, jadi `#1B6C80` ditulis `0xFF1B6C80`.

**Kalau tidak ada.** Kalau `0xFF` hilang, warnanya menjadi tembus pandang total dan seolah tidak tampil.

## Mau mengubah sesuatu?

### Mengganti warna utama aplikasi

Cari kode ini:

```dart
static const accent = Color(0xFF1B6C80); // warna utama
```

Ganti menjadi:

```dart
static const accent = Color(0xFF6A3FB5); // warna utama
```

**Hasilnya.** Tombol, progress bar, dan lesson selesai menjadi ungu. Supaya serasi, ganti juga `soft`, `track`, dan `ink` dengan ungu yang lebih muda dan lebih tua.

### Mengganti warna latar layar

Cari kode ini:

```dart
static const ground = Color(0xFFF6F9FA); // latar layar
```

Ganti menjadi:

```dart
static const ground = Color(0xFFFFFDF5); // latar layar
```

**Hasilnya.** Semua layar berlatar krem muda.

### Membuat sudut kartu dan tombol lebih bulat

Cari kode ini:

```dart
static const radius = 8.0;
```

Ganti menjadi:

```dart
static const radius = 16.0;
```

**Hasilnya.** Semua kartu, tombol, dan pilihan jawaban menjadi lebih bulat.

### Memperbesar judul di semua layar

Cari kode ini:

```dart
fontSize: 24,
height: 1.2,
```

Ganti menjadi:

```dart
fontSize: 28,
height: 1.2,
```

**Hasilnya.** Judul `AppText.h1` membesar, termasuk pertanyaan soal. Cek soal yang panjang di HP kecil.

### Mengganti jenis huruf

Cari kode ini:

```dart
static const sans = 'IBMPlexSans';
```

Ganti menjadi:

```dart
static const sans = 'Poppins';
```

**Hasilnya.** Berlaku setelah file huruf Poppins ditaruh di `mobile/assets/fonts/` dan didaftarkan di bagian `fonts:` pada `mobile/pubspec.yaml`. Kalau belum didaftarkan, aplikasi memakai huruf bawaan HP.

## Hati-hati

- Pastikan tulisan tetap terbaca di atas warna baru, contoh tulisan putih di tombol berwarna `accent`.
- Kalau hanya ingin mengubah satu layar, jangan ubah file ini. Ubah di file layarnya.
- Warna yang tidak berubah setelah hot reload (`r`) biasanya berubah setelah hot restart (`R`).

## Terhubung dengan

- Hampir semua file di `screens/` dan `widgets/` : memakai warna dan gaya teks dari sini
