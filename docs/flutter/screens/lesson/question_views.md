# question_views.dart

**Pemilih tampilan soal**

Lokasi: `mobile/lib/screens/lesson/question_views.dart`

Di aplikasi: Tidak terlihat langsung. Menentukan tampilan mana yang muncul untuk setiap jenis soal.

## Fungsinya

Ada tiga isi di file ini: wadah jawaban pemain (`QAnswer`), pemilih tampilan (`buildQuestionView`), dan logika bersama untuk soal pilihan (`ChoiceLogic`).

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `QAnswer` | Jawaban yang sedang dipilih dan apakah sudah lengkap | Tombol Periksa tidak tahu kapan harus menyala |
| `buildQuestionView` | Memilih tampilan sesuai jenis soal | Tempat menjawab tidak tampil |
| `ChoiceLogic` | Logika memilih dan mewarnai jawaban | Tiga file soal pilihan harus menulis kode yang sama |
| `stateOf` | Menentukan warna satu pilihan | Pilihan tidak berubah warna |
| `tagOf` | Label "Jawaban benar" dan "Pilihanmu" | Pemain harus menebak arti warnanya |
| `options` | Menggambar daftar pilihan | Pilihan jawaban tidak tampil |

## Kode penting

### Jawaban terkunci setelah Periksa

```dart
void pick(int i) {
  if (locked) return;
```

**Gunanya.** Pilihan tidak bisa diganti setelah jawaban dikirim.

**Kalau tidak ada.** Pemain bisa memindahkan pilihan setelah melihat jawaban yang benar. Nilainya tidak berubah, tetapi tampilannya membingungkan.

## Mau mengubah sesuatu?

### Mengganti label jawaban

Cari kode ini:

```dart
'Pilihanmu',
bg: AppColors.negSoft,
```

Ganti menjadi:

```dart
'Jawabanmu tadi',
bg: AppColors.negSoft,
```

**Hasilnya.** Label merah pada pilihan yang salah berubah.

### Mengatur jarak antar pilihan

Cari kode ini:

```dart
const SizedBox(height: 12),
```

Ganti menjadi:

```dart
const SizedBox(height: 16),
```

**Hasilnya.** Pilihan jawaban di soal Prediksi output dan Temukan bug lebih renggang.

### Mengganti ukuran huruf pilihan

Cari kode ini:

```dart
? const TextStyle(fontFamily: AppTheme.mono, fontSize: 15)
```

Ganti menjadi:

```dart
? const TextStyle(fontFamily: AppTheme.mono, fontSize: 17)
```

**Hasilnya.** Tulisan pilihan membesar.

## Hati-hati

- Menambah jenis soal baru berarti menambah satu baris di `switch`. Kalau lupa, analyzer menampilkan error di sini.

## Terhubung dengan

- `output_view.dart`, `fill_view.dart`, `spot_bug_view.dart` : memakai `ChoiceLogic`
- `parsons_view.dart`, `write_code_view.dart` : punya logika sendiri
