# register_screen.dart

**Daftar dan Masuk**

Lokasi: `mobile/lib/screens/onboarding/register_screen.dart`

Di aplikasi: Formulir dengan dua tab, Daftar dan Masuk.

## Fungsinya

Satu layar untuk dua keperluan. Tab Daftar berisi nama, email, dan kata sandi. Tab Masuk hanya email dan kata sandi, ditambah tautan "Lupa kata sandi?".

## Peta layar

| Yang terlihat di layar | Kodenya |
|---|---|
| Tombol kembali dan progress | `OnboardTop` |
| Tab Daftar dan Masuk | `SegmentedChoice` |
| Judul "Buat akunmu" | `Text` dengan `AppText.h1` |
| Isian nama, email | `TextFormField` |
| Isian kata sandi | `PasswordField` |
| Pesan merah | `FormMessage(serverError!)` |
| Tombol bawah | `AppButton` |

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `mode` | Tab yang aktif: 0 Daftar, 1 Masuk | Layar hanya bisa untuk satu keperluan |
| `_form` | Memeriksa semua isian sekaligus | Formulir kosong tetap terkirim |
| `_submit` | Mengirim data ke server | Tombol tidak melakukan apa pun |
| `_verify` | Membuka layar kode verifikasi | Pemain tidak bisa menyelesaikan pendaftaran |
| `_forgot` | Membuka Lupa kata sandi | Tautannya tidak berfungsi |

## Urutan kerjanya

1. Pemain mengisi formulir dan menekan tombol.
2. Isian diperiksa di aplikasi. Kalau ada yang salah, pesan merah muncul di bawah isian.
3. Daftar: server mengirim kode ke email, lalu layar kode verifikasi terbuka.
4. Masuk: server memeriksa akun, lalu Home terbuka.

## Kode penting

### Mencegah tombol ditekan dua kali

```dart
if (loading || !_form.currentState!.validate()) return;
```

**Gunanya.** Berhenti kalau masih mengirim atau isian belum benar.

**Kalau tidak ada.** Ketukan dua kali bisa mengirim dua kode verifikasi.

### Isian nama hanya saat Daftar

```dart
if (isRegister) ...[
```

**Gunanya.** Menampilkan isian nama hanya di tab Daftar.

**Kalau tidak ada.** Pemain lama diminta mengisi nama saat login.

## Mau mengubah sesuatu?

### Mengganti judul

Cari kode ini:

```dart
isRegister ? 'Buat akunmu' : 'Masuk ke akunmu',
```

Ganti menjadi:

```dart
isRegister ? 'Yuk, daftar dulu' : 'Masuk ke akunmu',
```

**Hasilnya.** Judul di tab Daftar berubah. Tulisan setelah tanda `:` dipakai di tab Masuk.

### Mengganti contoh nama di dalam kotak

Cari kode ini:

```dart
decoration: yoInput('Contoh: Rina'),
```

Ganti menjadi:

```dart
decoration: yoInput('Nama yang tampil di peringkat'),
```

**Hasilnya.** Tulisan redup di isian nama berubah.

### Mengganti tulisan tombol

Cari kode ini:

```dart
loading ? 'Memproses...' : (isRegister ? 'Daftar' : 'Masuk'),
```

Ganti menjadi:

```dart
loading ? 'Memproses...' : (isRegister ? 'Kirim kode ke emailku' : 'Masuk'),
```

**Hasilnya.** Tombol di tab Daftar menjelaskan apa yang terjadi berikutnya.

## Hati-hati

- Mengganti nama tab `['Daftar', 'Masuk']` boleh, tetapi urutannya jangan ditukar. Angka 0 dan 1 dipakai di seluruh file.
- Isian baru harus dibuatkan `TextEditingController`, dibersihkan di `dispose`, dan dikirim di `_submit`.

## Terhubung dengan

- `screens/onboarding/verify_email_screen.dart` : setelah Daftar
- `screens/onboarding/forgot_password_screen.dart` : dari tautan lupa sandi
- `widgets/form_fields.dart` : gaya dan pemeriksaan isian
