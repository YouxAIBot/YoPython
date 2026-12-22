# profile_screen.dart

**Profil**

Lokasi: `mobile/lib/screens/home/profile_screen.dart`

Di aplikasi: Tab Profil. Statistik, tombol suara, keaktifan 14 hari, dan tombol keluar.

## Fungsinya

Menampilkan ringkasan pencapaian pemain. Semua angkanya dari `AppState.user`, jadi layar ini tidak mengambil data sendiri.

## Peta layar

| Yang terlihat di layar | Kodenya |
|---|---|
| Tombol keluar di kanan atas | `IconButton` dengan `Icons.logout` |
| Bulatan huruf, nama, divisi | `Row` pertama di `_content` |
| Empat kotak angka | `GridView.count` dari daftar `stats` |
| Kartu "Suara" | `CardBox` dengan `Switch` |
| Kotak-kotak keaktifan | `CardBox` "Keaktifan harian" |

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `_months` | Nama bulan singkat | "bergabung Des 2026" tidak bisa ditulis |
| `_heatColors` | Lima warna dari kosong sampai paling aktif | Kotak keaktifan tidak punya warna |
| `_logout` | Bertanya dulu, lalu keluar akun | Pemain tidak bisa berganti akun |
| `_content` | Menyusun seluruh isi | Layar kosong |

## Kode penting

### Bertanya sebelum keluar

```dart
if (ok != true) return;
```

**Gunanya.** Keluar akun hanya berjalan kalau pemain memilih "Keluar" di kotak pertanyaan.

**Kalau tidak ada.** Menekan "Batal" tetap mengeluarkan pemain dari akunnya.

## Mau mengubah sesuatu?

### Mengganti nama statistik

Cari kode ini:

```dart
('Lesson selesai', '${user.lessonsDone}'),
```

Ganti menjadi:

```dart
('Lesson tamat', '${user.lessonsDone}'),
```

**Hasilnya.** Tulisan kecil di kotak itu berubah. Bagian pertama judulnya, bagian kedua angkanya.

### Mengatur tinggi kotak statistik

Cari kode ini:

```dart
childAspectRatio: 2.4,
```

Ganti menjadi:

```dart
childAspectRatio: 2.0,
```

**Hasilnya.** Kotak menjadi lebih tinggi. Angka ini adalah lebar dibagi tinggi, jadi semakin kecil semakin tinggi.

### Mengganti ukuran angka statistik

Cari kode ini:

```dart
fontSize: 20,
fontWeight: FontWeight.w500,
```

Ganti menjadi:

```dart
fontSize: 24,
fontWeight: FontWeight.w500,
```

**Hasilnya.** Angka statistik membesar.

### Mengganti warna keaktifan

Cari kode ini:

```dart
Color(0xFF8EC1CF),
AppColors.accent,
AppColors.ink,
```

Ganti menjadi:

```dart
Color(0xFF9BE0B4),
AppColors.pos,
AppColors.posInk,
```

**Hasilnya.** Tiga tingkat paling aktif menjadi hijau. Urutannya dari sedang sampai paling aktif.

### Mengatur jarak antar kartu

Cari kode ini:

```dart
const SizedBox(height: 14),
```

Ganti menjadi:

```dart
const SizedBox(height: 20),
```

**Hasilnya.** Jarak antara kartu lebih longgar. Kode ini muncul dua kali, ubah keduanya supaya seragam.

## Hati-hati

- Daftar `stats` dirancang untuk empat kotak. Menambah kotak kelima membuat satu kotak kosong di kanan bawah.

## Terhubung dengan

- `state/app_state.dart` : sumber semua angka
- `services/sound_service.dart` : tombol Suara
- `screens/onboarding/welcome_screen.dart` : tujuan setelah keluar
