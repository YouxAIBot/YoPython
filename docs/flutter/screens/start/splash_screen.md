# splash_screen.dart

**Layar pembuka**

Lokasi: `mobile/lib/screens/start/splash_screen.dart`

Di aplikasi: Layar gelap dengan logo, tulisan "YoPython", dan "Welcome" saat aplikasi baru dibuka.

## Fungsinya

Menampilkan animasi pembuka sambil memeriksa apakah pemain sudah login. Hasilnya menentukan layar berikutnya.

## Peta layar

| Yang terlihat di layar | Kodenya |
|---|---|
| Logo yang membesar | `ScaleTransition` dengan `YoMark(size: 96)` |
| Tulisan "YoPython" | `FadeTransition` pertama |
| Tulisan "Welcome" | `FadeTransition` kedua |
| Logo menangis | `OfflineView`, hanya saat server tidak terjangkau |

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `_c` | Pengatur waktu animasi, 1,6 detik | Logo dan tulisan tidak bergerak |
| `_boot` | Memeriksa login dan memilih layar berikutnya | Aplikasi berhenti di layar pembuka |
| `_retry` | Mencoba lagi saat offline | Tombol Coba lagi tidak berfungsi |

## Urutan kerjanya

1. Suara pembuka dan animasi dimulai bersamaan.
2. Kalau ada token login, data pemain diambil dari server.
3. Token masih berlaku: buka Home. Belum login atau token ditolak: buka Welcome.
4. Server tidak terjangkau: tampilkan logo menangis dan tombol Coba lagi.

## Kode penting

### Waktu tampil paling singkat

```dart
final minShow = Future<void>.delayed(const Duration(milliseconds: 1800));
```

**Gunanya.** Layar pembuka tampil minimal 1,8 detik supaya animasinya selesai.

**Kalau tidak ada.** Di internet cepat, animasi terpotong dan layar langsung berganti.

## Mau mengubah sesuatu?

### Mengganti warna latar

Cari kode ini:

```dart
backgroundColor: AppColors.ink,
```

Ganti menjadi:

```dart
backgroundColor: AppColors.accent,
```

**Hasilnya.** Layar pembuka menjadi biru kehijauan yang lebih terang.

### Mengganti tulisan "Welcome"

Cari kode ini:

```dart
'Welcome',
style: TextStyle(color: Color(0xD9FFFFFF), fontSize: 16),
```

Ganti menjadi:

```dart
'Selamat datang',
style: TextStyle(color: Color(0xD9FFFFFF), fontSize: 16),
```

**Hasilnya.** Tulisan di bawah nama aplikasi berubah. Suaranya tetap berbunyi "Welcome" sampai file `welcome.mp3` diganti.

### Memperbesar logo

Cari kode ini:

```dart
child: const YoMark(size: 96, color: Color(0xFF7CC4D6)),
```

Ganti menjadi:

```dart
child: const YoMark(size: 128, color: Color(0xFF7CC4D6)),
```

**Hasilnya.** Logo pembuka membesar.

### Mempercepat layar pembuka

Cari kode ini:

```dart
final minShow = Future<void>.delayed(const Duration(milliseconds: 1800));
```

Ganti menjadi:

```dart
final minShow = Future<void>.delayed(const Duration(milliseconds: 1000));
```

**Hasilnya.** Layar berikutnya muncul lebih cepat. Kurangi juga lama animasi `_c` (1600) supaya tidak terpotong.

## Hati-hati

- Jangan menghapus `if (!mounted) return;`. Baris itu mencegah error kalau layar sudah ditutup saat server menjawab.

## Terhubung dengan

- `screens/home/main_shell.dart` : tujuan kalau sudah login
- `screens/onboarding/welcome_screen.dart` : tujuan kalau belum login
