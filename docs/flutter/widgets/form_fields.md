# form_fields.dart

**Komponen formulir**

Lokasi: `mobile/lib/widgets/form_fields.dart`

Di aplikasi: Kotak isian di layar Daftar, Masuk, dan Lupa kata sandi.

## Fungsinya

Mengumpulkan bagian formulir yang dipakai bersama: gaya kotak isian, pemeriksaan email, judul isian, kotak pesan, dan isian kata sandi.

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `yoInput` | Gaya kotak isian | Kotak isian memakai gaya bawaan Flutter |
| `validateEmail` | Memeriksa bentuk email sebelum dikirim | Email salah ketik baru ketahuan setelah server menjawab |
| `FieldLabel` | Judul kecil di atas isian | Pemain tidak tahu isian itu untuk apa |
| `FormMessage` | Kotak pesan merah atau hijau | Pesan dari server tidak terlihat |
| `PasswordField` | Isian kata sandi dengan tombol mata | Kata sandi terlihat atau tidak bisa diintip |

## Kode penting

### Menyembunyikan kata sandi

```dart
obscureText: hidden,
```

**Gunanya.** Kata sandi tampil sebagai titik sampai tombol mata ditekan.

**Kalau tidak ada.** Kata sandi terlihat oleh orang di sekitar.

## Mau mengubah sesuatu?

### Mengganti petunjuk kata sandi

Cari kode ini:

```dart
this.hint = 'Minimal 8 karakter',
```

Ganti menjadi:

```dart
this.hint = 'Buat kata sandi, minimal 8 huruf atau angka',
```

**Hasilnya.** Tulisan redup di dalam kotak kata sandi berubah.

### Mengganti pesan email salah

Cari kode ini:

```dart
return 'Format email belum benar';
```

Ganti menjadi:

```dart
return 'Email harus seperti nama@email.com';
```

**Hasilnya.** Pesan merah di bawah isian email berubah.

### Mengatur jarak antar isian

Cari kode ini:

```dart
padding: const EdgeInsets.only(bottom: 6, top: 14),
```

Ganti menjadi:

```dart
padding: const EdgeInsets.only(bottom: 6, top: 20),
```

**Hasilnya.** Jarak antara satu isian dan isian berikutnya lebih longgar.

## Hati-hati

- Syarat 8 karakter juga diperiksa server. Mengurangi angkanya di sini tidak membuat kata sandi pendek diterima.
- `validateEmail` hanya memeriksa bentuknya. Apakah emailnya benar-benar ada diperiksa server.

## Terhubung dengan

- `screens/onboarding/register_screen.dart`
- `screens/onboarding/forgot_password_screen.dart`
- `screens/onboarding/verify_email_screen.dart`
