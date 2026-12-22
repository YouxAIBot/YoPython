# output_view.dart

**Soal Prediksi output**

Lokasi: `mobile/lib/screens/lesson/output_view.dart`

Di aplikasi: Kode Python dan beberapa pilihan. Pemain menebak apa yang dicetak.

## Fungsinya

Tampilan soal yang paling sederhana. Di atas ada kode, di bawahnya daftar pilihan. Semua logika memilih dan mewarnai diambil dari `ChoiceLogic`.

## Peta layar

| Yang terlihat di layar | Kodenya |
|---|---|
| Kotak kode | `CodeBlock(widget.q.code)` |
| Daftar pilihan | `options()` |

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `with ChoiceLogic<OutputView>` | Meminjam logika soal pilihan | File ini harus menulis ulang semua logikanya |
| `cq`, `locked`, `solution`, `onChanged` | Menghubungkan data layar ini ke `ChoiceLogic` | `ChoiceLogic` tidak tahu soal mana yang sedang tampil |

## Kode penting

### Kode ditampilkan sebelum pilihan

```dart
CodeBlock(widget.q.code),
const SizedBox(height: 16),
options(),
```

**Gunanya.** Urutan di dalam `children` sama dengan urutan di layar, dari atas ke bawah.

**Kalau tidak ada.** Tanpa `CodeBlock`, pemain menebak tanpa melihat kodenya.

## Mau mengubah sesuatu?

### Mengganti ukuran huruf kode di soal ini saja

Cari kode ini:

```dart
CodeBlock(widget.q.code),
```

Ganti menjadi:

```dart
CodeBlock(widget.q.code, fontSize: 18),
```

**Hasilnya.** Kode membesar hanya di soal Prediksi output.

### Mengatur jarak kode dan pilihan

Cari kode ini:

```dart
const SizedBox(height: 16),
```

Ganti menjadi:

```dart
const SizedBox(height: 24),
```

**Hasilnya.** Pilihan turun lebih jauh dari kotak kode.

## Hati-hati

- Untuk mengubah tampilan pilihannya, buka `options()` di `question_views.dart`.

## Terhubung dengan

- `screens/lesson/question_views.dart` : sumber logika pilihan
- `widgets/code_view.dart` : kotak kode
