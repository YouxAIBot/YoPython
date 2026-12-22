# verify_email_screen.dart

**Kode verifikasi email**

Lokasi: `mobile/lib/screens/onboarding/verify_email_screen.dart`

Di aplikasi: Layar "Cek emailmu" dengan enam kotak angka.

## Fungsinya

Langkah terakhir pendaftaran. Pemain memasukkan enam angka dari email. Kode langsung diperiksa begitu angka keenam diketik, jadi tidak ada tombol kirim.

## Peta layar

| Yang terlihat di layar | Kodenya |
|---|---|
| Ikon amplop | `CircleAvatar` dengan `Icons.mark_email_unread_outlined` |
| Judul "Cek emailmu" | `Text` pertama di `_content` |
| Alamat email pemain | `TextSpan` tebal |
| Enam kotak | `CodeInput`, dibungkus `Shake` |
| Pesan merah atau hijau | `FormMessage` |
| "Kirim ulang kode" | `TextButton` |

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `_startWait` | Hitung mundur sebelum boleh kirim ulang | Tombol kirim ulang bisa ditekan terus |
| `_run` | Menjalankan permintaan dan menangani error | Pesan kode salah tidak tampil |
| `_verify` | Mengirim kode ke server | Akun tidak pernah dibuat |
| `_resend` | Meminta kode baru | Pemain yang emailnya terlambat tidak bisa melanjutkan |
| `_typed` | Memeriksa setiap ketikan | Kode tidak diperiksa otomatis |

## Kode penting

### Memeriksa otomatis

```dart
if (value.length == CodeInput.length) _verify();
```

**Gunanya.** Kode dikirim begitu jumlah angkanya lengkap.

**Kalau tidak ada.** Pemain mengetik enam angka dan tidak terjadi apa-apa, karena tidak ada tombol kirim.

### Kode hangus

```dart
if (e.code == 'registration_expired') {
```

**Gunanya.** Kalau kode sudah tidak berlaku, pemain dikembalikan ke formulir Daftar dengan penjelasan.

**Kalau tidak ada.** Pemain terjebak di layar ini dengan kode yang tidak bisa dipakai.

## Mau mengubah sesuatu?

### Mengganti judul

Cari kode ini:

```dart
const Text('Cek emailmu', style: AppText.h1, textAlign: TextAlign.center),
```

Ganti menjadi:

```dart
const Text('Satu langkah lagi!', style: AppText.h1, textAlign: TextAlign.center),
```

**Hasilnya.** Judul layar berubah.

### Mengganti tulisan bantuan di bawah

Cari kode ini:

```dart
'Tidak ada di kotak masuk? Cek folder spam.\nSalah email? Tekan tombol kembali di kiri atas.',
```

Ganti menjadi:

```dart
'Tidak ada di kotak masuk? Cek folder spam atau promosi.\nSalah email? Tekan tombol kembali di kiri atas.',
```

**Hasilnya.** Kalimat bantuan berubah. Tanda `\n` berarti pindah baris.

### Mengatur jarak di atas kotak kode

Cari kode ini:

```dart
const SizedBox(height: 28),
```

Ganti menjadi:

```dart
const SizedBox(height: 40),
```

**Hasilnya.** Kotak kode turun sedikit dari tulisan di atasnya.

## Hati-hati

- Lama tunggu kirim ulang (60 detik) dan masa berlaku kode (15 menit) ditentukan server, bukan di file ini.

## Terhubung dengan

- `widgets/code_input.dart` : enam kotak angka
- `screens/onboarding/register_screen.dart` : layar sebelumnya
- `screens/home/main_shell.dart` : tujuan setelah berhasil
