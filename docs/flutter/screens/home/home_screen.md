# home_screen.dart

**Home, peta belajar**

Lokasi: `mobile/lib/screens/home/home_screen.dart`

Di aplikasi: Tab Belajar. Berisi spanduk tahap, daftar unit, dan jalur lesson.

## Fungsinya

Menampilkan seluruh perjalanan belajar dari Unit 1 sampai Unit 12. Pemain melihat lesson yang sudah selesai, yang sedang giliran, dan yang terkunci, lalu memulai dari sini.

## Peta layar

| Yang terlihat di layar | Kodenya |
|---|---|
| Logo di kiri atas | `Brand` |
| Streak, nyawa, XP | `StatBar`, membuka info nyawa saat diketuk |
| Spanduk "Beginner 1" | `_TrackHeader` |
| "Unit 1 · Pengenalan" dan progress | `_UnitHeader` |
| Tombol "Lompat ke Unit ..." | `AppButton` di dalam `_UnitHeader` |
| Bulatan dan garis jalur | `_node` dan `connector` di `_PathItem` |
| Kartu lesson yang sedang giliran | Bagian `if (isCurrent)` di `_PathItem` |
| Kartu "Ulangi soal yang salah" | `CardBox` di akhir `ListView` |

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `_load` | Mengambil materi dan data pemain | Home selamanya memuat |
| `_body` | Memilih tampilan: memuat, offline, error, atau isi | Error dari server membuat layar kosong |
| `_TrackHeader` | Spanduk tahap | Batas Beginner 1 dan Beginner 2 tidak terlihat |
| `_UnitHeader` | Judul unit, progress, dan tombol lompat | Lesson tidak dikelompokkan |
| `_PathItem` | Satu lesson di jalur | Tidak ada lesson yang bisa dibuka |
| `showHeartsSheet` | Panel info nyawa dari bawah layar | Baris nyawa tidak menampilkan apa pun saat diketuk |

## Urutan kerjanya

1. Materi dan data pemain diambil bersamaan dari server.
2. Tahap, unit, dan lesson digambar berurutan.
3. Pemain mengetuk lesson. Kalau nyawa habis, layar Nyawa Habis terbuka. Kalau tidak, kartu materi terbuka.
4. Setelah kuis selesai, Home mengambil data baru sendiri.

## Kode penting

### Memuat ulang setelah kuis

```dart
AppState.progressTick.addListener(_load);
```

**Gunanya.** Menjalankan `_load` setiap kali sebuah kuis selesai.

**Kalau tidak ada.** Lesson yang baru selesai masih tampil sebagai lesson berikutnya.

### Memeriksa nyawa sebelum membuka lesson

```dart
if (!lesson.isTimed && !done && (AppState.user.value?.hearts ?? 1) <= 0) {
```

**Gunanya.** Lesson biasa tidak bisa dibuka saat nyawa habis. Final, ujian, dan lesson yang sudah selesai tetap bisa.

**Kalau tidak ada.** Pemain baru tahu nyawanya habis setelah kuis gagal dibuka.

## Mau mengubah sesuatu?

### Mengganti warna spanduk tahap

Cari kode ini:

```dart
color: locked ? AppColors.raised : AppColors.accent,
```

Ganti menjadi:

```dart
color: locked ? AppColors.raised : AppColors.ink,
```

**Hasilnya.** Spanduk tahap yang terbuka menjadi biru tua. Warna sebelum tanda `:` dipakai saat tahap terkunci.

### Mengganti warna bulatan lesson selesai

Cari kode ini:

```dart
if (done) {
  node = _node(
    AppColors.accent,
```

Ganti menjadi:

```dart
if (done) {
  node = _node(
    AppColors.pos,
```

**Hasilnya.** Bulatan lesson yang selesai menjadi hijau. Garis penghubungnya diatur di `color: done ? AppColors.accent : AppColors.track`.

### Mengganti ukuran bulatan lesson

Cari kode ini:

```dart
width: 40,
height: 40,
```

Ganti menjadi:

```dart
width: 52,
height: 52,
```

**Hasilnya.** Bulatan di jalur membesar.

### Mengganti judul unit

Cari kode ini:

```dart
Text('Unit ${unit.number} · ${unit.title}', style: AppText.h1),
```

Ganti menjadi:

```dart
Text('Bab ${unit.number}: ${unit.title}', style: AppText.h1),
```

**Hasilnya.** "Unit 1 · Pengenalan" menjadi "Bab 1: Pengenalan". Bagian `${...}` diisi otomatis dari data, jadi jangan dihapus.

### Mengganti tulisan tombol lompat

Cari kode ini:

```dart
'Lompat ke Unit ${unit.number}',
```

Ganti menjadi:

```dart
'Sudah bisa? Tes ke Unit ${unit.number}',
```

**Hasilnya.** Tulisan tombol di setiap unit terkunci berubah.

### Mengatur jarak antar unit

Cari kode ini:

```dart
const SizedBox(height: 28),
```

Ganti menjadi:

```dart
const SizedBox(height: 44),
```

**Hasilnya.** Jarak antara akhir satu unit dan judul unit berikutnya lebih longgar.

### Mengatur jarak tepi layar

Cari kode ini:

```dart
padding: const EdgeInsets.fromLTRB(20, 8, 20, 24),
```

Ganti menjadi:

```dart
padding: const EdgeInsets.fromLTRB(28, 8, 28, 24),
```

**Hasilnya.** Isi Home lebih menjorok ke dalam. Urutannya kiri, atas, kanan, bawah.

## Hati-hati

- Nama unit, nama lesson, dan jumlah soal datang dari server. Menggantinya lewat panel admin, bukan di file ini.
- Kunci lesson juga diperiksa server. Mengubah tampilan gembok di sini tidak membuat lesson terbuka.

## Terhubung dengan

- `screens/lesson/material_screen.dart` : terbuka saat lesson diketuk
- `screens/lesson/skip_test_screen.dart` : terbuka dari tombol lompat
- `screens/lesson/no_hearts_screen.dart` : saat nyawa habis
- `widgets/stat_bar.dart` : baris streak, nyawa, dan XP
