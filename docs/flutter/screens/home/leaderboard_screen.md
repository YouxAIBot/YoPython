# leaderboard_screen.dart

**Peringkat mingguan**

Lokasi: `mobile/lib/screens/home/leaderboard_screen.dart`

Di aplikasi: Tab Peringkat. Daftar pemain dengan XP terbanyak minggu ini.

## Fungsinya

Menampilkan urutan pemain berdasarkan XP minggu berjalan, dari server. Posisi pemain sendiri diberi warna. Peringkat dimulai lagi setiap Senin pukul 00.00 WIB.

## Peta layar

| Yang terlihat di layar | Kodenya |
|---|---|
| "Peringkat minggu ini" | `Text` dengan `AppText.h1` |
| "reset dalam 5 hari 3 jam" | `_resetIn()` |
| "Kurang 20 XP lagi untuk masuk zona naik" | `TextSpan` dengan `$gap XP` |
| Satu baris pemain | `_Row` |
| Bulatan huruf | `CircleAvatar` di `_Row` |
| "Zona naik: 4 teratas naik divisi" | `Text` setelah baris keempat |
| Tanda "···" | Tampil kalau peringkat pemain di luar daftar |

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `_avatarColors` | Tujuh pasang warna bulatan huruf | Semua bulatan berwarna sama |
| `_load` | Mengambil data peringkat | Layar terus memuat |
| `_resetIn` | Menghitung sisa waktu sampai Senin | Pemain tidak tahu kapan peringkat dimulai ulang |
| `_Row` | Satu baris pemain | Daftar kosong |

## Kode penting

### Menandai baris sendiri

```dart
color: me ? AppColors.soft : null,
```

**Gunanya.** Baris milik pemain mendapat latar biru muda.

**Kalau tidak ada.** Pemain harus mencari namanya satu per satu.

### Nama panjang dipotong

```dart
overflow: TextOverflow.ellipsis,
```

**Gunanya.** Nama yang terlalu panjang diakhiri tiga titik.

**Kalau tidak ada.** Nama panjang mendorong angka XP keluar layar dan muncul garis kuning hitam.

## Mau mengubah sesuatu?

### Mengganti judul

Cari kode ini:

```dart
const Text('Peringkat minggu ini', style: AppText.h1),
```

Ganti menjadi:

```dart
const Text('Papan juara minggu ini', style: AppText.h1),
```

**Hasilnya.** Judul layar berubah.

### Mengganti warna baris sendiri

Cari kode ini:

```dart
color: me ? AppColors.soft : null,
```

Ganti menjadi:

```dart
color: me ? AppColors.posSoft : null,
```

**Hasilnya.** Baris milik pemain berlatar hijau muda.

### Mengganti tinggi dan jarak setiap baris

Cari kode ini:

```dart
height: 56,
padding: const EdgeInsets.symmetric(horizontal: 12),
```

Ganti menjadi:

```dart
height: 68,
padding: const EdgeInsets.symmetric(horizontal: 16),
```

**Hasilnya.** Baris lebih tinggi dan isinya lebih menjorok ke dalam.

### Memperbesar bulatan huruf

Cari kode ini:

```dart
radius: 18,
```

Ganti menjadi:

```dart
radius: 22,
```

**Hasilnya.** Bulatan huruf membesar. `radius` adalah setengah dari lebarnya.

### Mengganti tulisan "(kamu)"

Cari kode ini:

```dart
me ? '${entry.name} (kamu)' : entry.name,
```

Ganti menjadi:

```dart
me ? '${entry.name} ⭐' : entry.name,
```

**Hasilnya.** Nama pemain sendiri diberi bintang.

### Mengganti warna bulatan pemain lain

Cari kode ini:

```dart
(bg: Color(0xFFE4F0E8), fg: Color(0xFF1E5A38)),
```

Ganti menjadi:

```dart
(bg: Color(0xFFFFE9C7), fg: Color(0xFF7A4A00)),
```

**Hasilnya.** Bulatan pertama menjadi oranye muda. `bg` warna latar, `fg` warna hurufnya.

## Hati-hati

- Urutan, jumlah pemain yang tampil, dan jumlah zona naik ditentukan server di `backend/config/yopython.php` (`leaderboard_size`, `promote_zone`).
- Nama divisi mengikuti total XP. Semua pemain masih berada di satu papan yang sama.

## Terhubung dengan

- `services/api_client.dart` : mengambil data peringkat
- `widgets/states.dart` : tampilan memuat dan offline
