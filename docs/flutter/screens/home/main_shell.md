# main_shell.dart

**Kerangka tiga tab**

Lokasi: `mobile/lib/screens/home/main_shell.dart`

Di aplikasi: Menu bawah berisi Belajar, Peringkat, dan Profil.

## Fungsinya

Membungkus tiga layar utama dan menampilkan menu bawah. File ini tidak punya isi sendiri, hanya mengatur layar mana yang terlihat.

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `tab` | Nomor tab aktif: 0, 1, atau 2 | Menu bawah tidak bisa berpindah |
| `IndexedStack` | Menumpuk ketiga layar dan menampilkan satu | Setiap pindah tab, layar dimuat ulang dari awal |
| `NavigationBarTheme` | Warna menu bawah | Menu memakai warna bawaan Flutter |
| `NavigationDestination` | Satu tombol menu | Tab itu hilang dari menu |

## Kode penting

### Posisi layar tidak hilang

```dart
child: IndexedStack(
  index: tab,
```

**Gunanya.** Ketiga layar tetap hidup. Posisi gulir di Home tidak kembali ke atas saat pemain membuka Profil.

**Kalau tidak ada.** Home mengambil data dan kembali ke atas setiap kali tabnya dibuka.

## Mau mengubah sesuatu?

### Mengganti nama tab

Cari kode ini:

```dart
label: 'Peringkat',
```

Ganti menjadi:

```dart
label: 'Juara',
```

**Hasilnya.** Tulisan di menu bawah berubah. Judul di dalam layarnya diatur di `leaderboard_screen.dart`.

### Mengganti ikon tab

Cari kode ini:

```dart
icon: Icon(Icons.menu_book_outlined),
selectedIcon: Icon(Icons.menu_book),
```

Ganti menjadi:

```dart
icon: Icon(Icons.school_outlined),
selectedIcon: Icon(Icons.school),
```

**Hasilnya.** Ikon buku menjadi topi wisuda. `icon` dipakai saat tab tidak aktif, `selectedIcon` saat aktif.

### Mengganti warna penanda tab aktif

Cari kode ini:

```dart
indicatorColor: AppColors.soft,
```

Ganti menjadi:

```dart
indicatorColor: AppColors.posSoft,
```

**Hasilnya.** Lonjong di belakang ikon aktif menjadi hijau muda.

### Mengganti urutan tab

Cari kode ini:

```dart
children: const [HomeScreen(), LeaderboardScreen(), ProfileScreen()],
```

Ganti menjadi:

```dart
children: const [HomeScreen(), ProfileScreen(), LeaderboardScreen()],
```

**Hasilnya.** Profil pindah ke tengah. Urutan `NavigationDestination` di bawahnya **harus** ditukar juga, kalau tidak, tombol Peringkat membuka Profil.

## Hati-hati

- Jumlah layar di `children` dan jumlah `NavigationDestination` harus sama.

## Terhubung dengan

- `screens/home/home_screen.dart`, `leaderboard_screen.dart`, `profile_screen.dart` : isi ketiga tab
