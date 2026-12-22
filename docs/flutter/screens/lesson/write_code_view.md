# write_code_view.dart

**Soal Tulis kode dan Perbaiki kode**

Lokasi: `mobile/lib/screens/lesson/write_code_view.dart`

Di aplikasi: Editor gelap untuk mengetik kode, dengan tombol simbol di bawahnya.

## Fungsinya

Pemain mengetik kode sendiri. Satu tampilan dipakai untuk dua jenis soal: Tulis kode dimulai dari kosong atau sedikit kode awal, Perbaiki kode dimulai dari kode yang salah.

## Peta layar

| Yang terlihat di layar | Kodenya |
|---|---|
| Editor gelap | `TextField` di dalam `Container` |
| Tombol simbol `( )`, `" "`, Tab | `Wrap` berisi `ActionChip` |
| Kalimat bantuan | `Text` dengan `AppText.small` |
| "Contoh jawaban yang benar:" | Tampil setelah Periksa |

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `_code` | Isi editor, sudah berisi kode awal | Ketikan tidak bisa dibaca |
| `_symbols` | Daftar tombol simbol | Simbol harus dicari di keyboard HP |
| `_emit` | Melapor setiap ada ketikan | Tombol Periksa tidak menyala |
| `_insert` | Menyisipkan simbol di posisi kursor | Tombol simbol tidak berfungsi |

## Kode penting

### Kutip lurus

```dart
smartQuotesType:
    SmartQuotesType.disabled, // kutip lurus, bukan kutip miring
```

**Gunanya.** Mencegah HP mengganti `"` menjadi kutip miring.

**Kalau tidak ada.** Kode yang benar dianggap salah, karena Python tidak mengenal kutip miring.

### Kode awal belum dihitung jawaban

```dart
text.trim() != widget.q.starter.join('\n').trim();
```

**Gunanya.** Tombol Periksa menyala hanya kalau isi editor sudah diubah.

**Kalau tidak ada.** Pemain bisa mengirim kode salah yang belum diperbaiki dan kehilangan nyawa.

## Mau mengubah sesuatu?

### Menambah tombol simbol

Cari kode ini:

```dart
('+', ' + ', 0),
```

Ganti menjadi:

```dart
('+', ' + ', 0),
('*', ' * ', 0),
```

**Hasilnya.** Tombol `*` muncul. Tiga isinya: tulisan di tombol, teks yang disisipkan, dan mundur berapa huruf supaya kursor berada di dalam kurung.

### Mengganti tulisan redup di editor

Cari kode ini:

```dart
hintText: '# tulis kodemu di sini',
```

Ganti menjadi:

```dart
hintText: '# mulai ketik di sini',
```

**Hasilnya.** Tulisan redup di editor kosong berubah.

### Meninggikan editor

Cari kode ini:

```dart
minLines: 4,
maxLines: 12,
```

Ganti menjadi:

```dart
minLines: 7,
maxLines: 12,
```

**Hasilnya.** Editor langsung setinggi tujuh baris. `maxLines` batas sebelum isinya bisa digulir.

### Mengganti ukuran huruf editor

Cari kode ini:

```dart
style: AppText.mono.copyWith(color: AppColors.codeInk, height: 1.5),
```

Ganti menjadi:

```dart
style: AppText.mono.copyWith(color: AppColors.codeInk, height: 1.5, fontSize: 17),
```

**Hasilnya.** Kode yang diketik membesar.

## Hati-hati

- Batas 2000 huruf juga diperiksa server. Menaikkannya di sini saja membuat jawaban panjang ditolak.
- Kode pemain tidak dijalankan di HP. Hasilnya dihitung server.

## Terhubung dengan

- `screens/lesson/quiz_screen.dart` : mengirim kode ke server
- `backend/app/Services/CodeJudge.php` : menilai kode
