# code_input.dart

**Enam kotak kode verifikasi**

Lokasi: `mobile/lib/widgets/code_input.dart`

Di aplikasi: Kotak isian kode di layar "Cek emailmu".

## Fungsinya

Menampilkan enam kotak untuk kode dari email dengan keyboard angka. Sebenarnya hanya ada satu isian teks yang tembus pandang di atas kotak-kotak itu. Karena itu tombol hapus dan tempel (paste) bekerja seperti isian biasa.

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `length` | Jumlah kotak | Jumlah angka tidak punya batas |
| `controller` | Menyimpan angka yang diketik | Layar tidak bisa membaca kodenya |
| `focusNode` | Mengatur kapan keyboard muncul | Keyboard tidak muncul otomatis |
| `isError` | Membuat kotak merah | Kode salah tidak terlihat jelas |
| `_box` | Menggambar satu kotak | Angka yang diketik tidak terlihat |

## Kode penting

### Hanya menerima angka

```dart
FilteringTextInputFormatter.digitsOnly,
LengthLimitingTextInputFormatter(length),
```

**Gunanya.** Huruf dan spasi dibuang, dan isian berhenti di enam angka.

**Kalau tidak ada.** Kode yang ditempel bersama spasi dianggap salah oleh server.

### Keyboard angka

```dart
keyboardType: TextInputType.number,
```

**Gunanya.** HP menampilkan keyboard angka.

**Kalau tidak ada.** Keyboard huruf yang muncul, dan pemain harus berpindah sendiri.

## Mau mengubah sesuatu?

### Mengganti tinggi kotak

Cari kode ini:

```dart
height: 60,
alignment: Alignment.center,
```

Ganti menjadi:

```dart
height: 68,
alignment: Alignment.center,
```

**Hasilnya.** Kotak menjadi lebih tinggi.

### Mengatur jarak antar kotak

Cari kode ini:

```dart
if (i > 0) const SizedBox(width: 8),
```

Ganti menjadi:

```dart
if (i > 0) const SizedBox(width: 12),
```

**Hasilnya.** Kotak lebih renggang dan sedikit lebih sempit, karena lebar totalnya tetap 336.

### Mengganti warna kotak yang sudah terisi

Cari kode ini:

```dart
: active || filled
? AppColors.accent
```

Ganti menjadi:

```dart
: active || filled
? AppColors.pos
```

**Hasilnya.** Garis kotak yang aktif atau terisi menjadi hijau.

## Hati-hati

- Jangan mengganti `length` di sini saja. Server selalu mengirim enam angka, jadi keduanya harus diubah bersamaan.
- `Opacity(opacity: 0)` memang disengaja. Kalau dihapus, angka terlihat dobel.

## Terhubung dengan

- `screens/onboarding/verify_email_screen.dart` : layar yang memakainya
- `widgets/motion.dart` : getaran saat kode salah
