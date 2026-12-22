# forgot_password_screen.dart

**Lupa kata sandi**

Lokasi: `mobile/lib/screens/onboarding/forgot_password_screen.dart`

Di aplikasi: Layar untuk mengganti kata sandi lewat kode dari email.

## Fungsinya

Bekerja dalam dua langkah di satu layar. Langkah pertama meminta email. Langkah kedua meminta kode dari email dan kata sandi baru.

## Peta layar

| Yang terlihat di layar | Kodenya |
|---|---|
| Tombol kembali dan progress | `OnboardTop`, setengah di langkah 1 dan penuh di langkah 2 |
| Isian email | `TextFormField`, terkunci setelah kode dikirim |
| Isian kode dan kata sandi | Tampil setelah `codeSent` bernilai `true` |
| Tombol bawah | "Kirim kode", lalu berubah menjadi "Ganti kata sandi" |

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `codeSent` | Penanda langkah 1 atau langkah 2 | Kedua langkah tampil bersamaan |
| `_sendCode` | Meminta server mengirim kode | Email tidak pernah dikirim |
| `_reset` | Mengirim kode dan kata sandi baru | Kata sandi tidak berubah |
| `_run` | Mengatur keadaan memuat dan pesan error | Error dari server tidak terlihat |

## Kode penting

### Menutup layar dengan kabar berhasil

```dart
if (mounted) Navigator.of(context).pop(true);
```

**Gunanya.** Nilai `true` memberi tahu layar Masuk bahwa kata sandi sudah diganti, lalu pemberitahuan ditampilkan.

**Kalau tidak ada.** Pemain kembali ke layar Masuk tanpa tahu apakah penggantiannya berhasil.

## Mau mengubah sesuatu?

### Mengganti penjelasan langkah 1

Cari kode ini:

```dart
: 'Kami kirim kode 6 angka ke emailmu untuk mengganti kata sandi.',
```

Ganti menjadi:

```dart
: 'Tulis emailmu. Kodenya kami kirim ke sana.',
```

**Hasilnya.** Kalimat di bawah judul berubah.

### Mengganti jarak antar angka kode

Cari kode ini:

```dart
style: const TextStyle(fontSize: 20, letterSpacing: 6),
```

Ganti menjadi:

```dart
style: const TextStyle(fontSize: 20, letterSpacing: 12),
```

**Hasilnya.** Angka kode lebih renggang dan mudah dibaca.

## Hati-hati

- Server selalu menjawab dengan kalimat yang sama, baik email terdaftar maupun tidak. Itu disengaja supaya orang lain tidak bisa menebak siapa yang punya akun.

## Terhubung dengan

- `screens/onboarding/register_screen.dart` : layar yang membukanya
- `widgets/form_fields.dart` : isian dan pesan
