# states.dart

**Tampilan memuat, offline, dan error**

Lokasi: `mobile/lib/widgets/states.dart`

Di aplikasi: Logo yang bergerak saat memuat, logo menangis saat tidak ada internet, dan pesan error.

## Fungsinya

Setiap layar yang mengambil data dari server punya tiga keadaan selain berhasil: sedang memuat, tidak ada internet, dan gagal. Tampilan ketiganya ada di sini.

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `YoLoader` | Animasi logo saat memuat | Layar kosong selama menunggu |
| `OfflineView` | Logo menangis dan tombol Coba lagi | Pemain tidak tahu internetnya terputus |
| `_CryingMark` | Gambar logo dengan tetesan air mata | Hanya logo biasa yang tampil |
| `ErrorView` | Pesan error dan tombol Coba lagi | Pemain terjebak di layar gagal |

## Kode penting

### Animasi tidak langsung muncul

```dart
this.delay = const Duration(milliseconds: 500),
```

**Gunanya.** Animasi baru tampil setelah setengah detik.

**Kalau tidak ada.** Di internet cepat, animasi berkedip sekejap dan terlihat seperti gangguan.

## Mau mengubah sesuatu?

### Mengganti tulisan saat offline

Cari kode ini:

```dart
this.message = 'Sambungkan ke internet dulu',
```

Ganti menjadi:

```dart
this.message = 'Yah, internetmu terputus',
```

**Hasilnya.** Judul besar di layar logo menangis berubah.

### Mengganti penjelasan di bawahnya

Cari kode ini:

```dart
'YoPython butuh internet untuk memuat soal dan menyimpan progres.',
```

Ganti menjadi:

```dart
'Nyalakan Wi-Fi atau data seluler, lalu tekan Coba lagi.',
```

**Hasilnya.** Kalimat penjelasan berubah.

### Memperbesar logo saat memuat

Cari kode ini:

```dart
child: const Center(child: YoMark(size: 44)),
```

Ganti menjadi:

```dart
child: const Center(child: YoMark(size: 56)),
```

**Hasilnya.** Logo membesar. Kotaknya berukuran 64, jadi jangan lebih besar dari itu.

## Hati-hati

- Tulisan seperti "Memuat materi..." diatur di layar yang memanggilnya, contoh `YoLoader(message: 'Memuat materi...')` di `home_screen.dart`.

## Terhubung dengan

- `screens/home/`, `screens/lesson/quiz_screen.dart`, `screens/start/splash_screen.dart`
