# parsons_view.dart

**Soal Susun kode**

Lokasi: `mobile/lib/screens/lesson/parsons_view.dart`

Di aplikasi: Baris kode acak yang harus diketuk satu per satu supaya urutannya benar.

## Fungsinya

Pemain mengetuk baris di bawah untuk memindahkannya ke atas sesuai urutan. Mengetuk baris di atas mengembalikannya ke bawah.

## Peta layar

| Yang terlihat di layar | Kodenya |
|---|---|
| Kotak susunan jawaban | `CardBox` di bagian atas |
| Baris abu-abu yang sudah terpasang | `q.fixedTop` |
| Tempat yang masih kosong | `_Slot` |
| "Urutan yang benar:" | Tampil hanya kalau jawabannya salah |
| Baris yang bisa dipilih | Perulangan `q.bank` |

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `placed` | Nomor baris yang sudah dipindahkan, berurutan | Susunan pemain tidak tercatat |
| `_emit` | Melapor ke layar kuis | Tombol Periksa tidak pernah menyala |
| `_place`, `_remove` | Memindahkan dan mengembalikan baris | Baris tidak bisa disusun |
| `_isRight` | Membandingkan susunan dengan jawaban server untuk pewarnaan | Warna hijau dan merah tidak tampil |
| `_CodeLine` | Satu baris kode | Baris tidak terlihat |

## Kode penting

### Periksa menyala saat semua terisi

```dart
ready: placed.length == q.answerLength,
```

**Gunanya.** Tombol Periksa menunggu sampai semua tempat terisi.

**Kalau tidak ada.** Pemain bisa mengirim susunan yang belum selesai dan kehilangan nyawa.

### Baris kembar boleh ditukar

```dart
if (bank[order[i]].trim() != bank[placed[i]].trim()) return false;
```

**Gunanya.** Yang dibandingkan adalah isi barisnya. Dua baris `print(nama)` yang sama boleh ditukar tempatnya.

**Kalau tidak ada.** Susunan yang benar bisa berwarna merah hanya karena baris kembarnya tertukar.

## Mau mengubah sesuatu?

### Mengganti tulisan petunjuk

Cari kode ini:

```dart
'Ketuk baris untuk memindahkannya ke atas. Ketuk lagi untuk mengeluarkannya.',
```

Ganti menjadi:

```dart
'Ketuk baris untuk memindahkannya ke atas. Salah? Ketuk lagi barisnya.',
```

**Hasilnya.** Petunjuk di tengah layar berubah.

### Mengatur jarak antar baris pilihan

Cari kode ini:

```dart
const SizedBox(height: 10),
```

Ganti menjadi:

```dart
const SizedBox(height: 16),
```

**Hasilnya.** Baris yang bisa dipilih lebih renggang dan lebih mudah diketuk.

### Mengganti warna baris yang sudah terpasang

Cari kode ini:

```dart
_CodeLine(line, state: OptState.dim, fill: AppColors.raised),
```

Ganti menjadi:

```dart
_CodeLine(line, state: OptState.dim, fill: AppColors.soft),
```

**Hasilnya.** Baris yang sudah terpasang sejak awal menjadi biru muda.

## Hati-hati

- Aturan perbandingan di `_isRight` harus sama dengan server (`isCorrect` di `GameService.php`). Kalau berbeda, jawaban benar bisa berwarna merah.

## Terhubung dengan

- `screens/lesson/quiz_screen.dart` : menerima susunan jawaban
- `widgets/common.dart` : `OptionTile` dan `CardBox`
