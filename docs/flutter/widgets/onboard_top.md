# onboard_top.dart

**Bar atas pendaftaran**

Lokasi: `mobile/lib/widgets/onboard_top.dart`

Di aplikasi: Tombol kembali dan progress bar di layar Daftar, kode verifikasi, dan Lupa kata sandi.

## Fungsinya

Satu baris di bagian atas yang memberi tahu pemain sudah sampai langkah mana, dan menyediakan tombol kembali.

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `progress` | Isi progress bar dari 0 sampai 1 | Progress bar tidak punya nilai |
| Tombol kembali | Menutup layar | Pemain hanya bisa kembali lewat tombol HP |

## Kode penting

### Kembali dengan aman

```dart
onPressed: () => Navigator.of(context).maybePop(),
```

**Gunanya.** `maybePop` menutup layar hanya kalau ada layar sebelumnya.

**Kalau tidak ada.** Kalau memakai `pop` biasa di layar pertama, aplikasi menampilkan layar hitam.

## Mau mengubah sesuatu?

### Mengganti ikon kembali

Cari kode ini:

```dart
icon: const Icon(Icons.arrow_back_ios_new, size: 20),
```

Ganti menjadi:

```dart
icon: const Icon(Icons.arrow_back, size: 20),
```

**Hasilnya.** Ikon menjadi panah bergaris khas Android.

### Mengatur tinggi bar

Cari kode ini:

```dart
height: 56,
```

Ganti menjadi:

```dart
height: 64,
```

**Hasilnya.** Bar atas lebih tinggi di ketiga layar.

## Hati-hati

- `SizedBox(width: 48)` di kanan menyeimbangkan lebar tombol kembali supaya progress bar tetap di tengah.

## Terhubung dengan

- `screens/onboarding/` : `register_screen`, `verify_email_screen`, dan `forgot_password_screen`
