# Sistem Informasi Kasir dan Penjualan — Toko Felisya

Aplikasi web kasir (Point of Sale) dan pencatatan penjualan untuk **Toko Felisya** (Jl. Raya Bandar Krajan, Kec. Bandar, Kabupaten Pacitan), dibangun menggunakan **CodeIgniter 4**, **MySQL**, dan **Bootstrap 5**. Dibuat sebagai proyek UAS Mata Kuliah **Testing & Implementasi Sistem (TIS)**.

## Fitur Utama

- **Autentikasi & Hak Akses** (session, `password_hash`/`password_verify`, CSRF aktif):
  - **Pemilik**: akses penuh ke seluruh menu, kelola data master, batalkan transaksi, dashboard, dan laporan.
  - **Kasir**: transaksi penjualan, lihat produk & stok, stok masuk & pelunasan tempo, pengeluaran, dan tutup kas harian.
- **Transaksi Kasir Satu Layar (POS)**:
  - Mendukung **scanner barcode USB**, **mode keyboard**, dan **scan kamera HP/webcam** (`html5-qrcode` + `@ericblade/quagga2` untuk format EAN-13, EAN-8, UPC-A, dan Code 128).
  - Mendukung **dual barcode** (`barcode` eceran dan `barcode_grosir` per pak/renceng/dus) sehingga scan kemasan grosir otomatis memakai harga grosir dan mengurangi stok `qty × isi`.
  - Metode pembayaran **Tunai**, **Transfer**, dan **DANA/E-Wallet**.
  - Harga, total, dan kembalian dihitung di server dalam transaksi database dengan penguncian baris (`FOR UPDATE`) agar stok tidak pernah negatif.
  - Cetak **struk thermal 58 mm**.
- **Stok Masuk & Tagihan Tempo**:
  - Pencatatan banyak baris produk, status `lunas`/`tempo`, metode `tunai`/`transfer`, pembaruan otomatis `stok` dan `harga_beli`, peringatan jatuh tempo, dan pelunasan sekali penuh.
- **Pengeluaran & Tutup Kas Harian**:
  - `kas_seharusnya = modal_awal + penjualan tunai selesai − bayar tunai ke sales (tgl lunas) − pengeluaran`
  - `selisih = uang_fisik − kas_seharusnya`, `disetor ≤ uang_fisik`
  - Setelah kas ditutup, data pada tanggal tersebut otomatis dikunci.
- **Dashboard & Laporan (Khusus Pemilik)**:
  - Ringkasan penjualan & laba kotor hari ini, grafik penjualan 7 hari (`Chart.js`), peringatan stok menipis, laporan omzet harian/bulanan, produk terlaris, pembayaran ke sales, rekap kas, dan tampilan cetak.

## Teknologi

- **Backend**: PHP 8.2+, CodeIgniter 4 (`v4.7.7`)
- **Database**: MySQL / MariaDB (`db_kasir_felisya`)
- **Frontend**: Bootstrap 5.3, Bootstrap Icons, Chart.js
- **Barcode Scanner**: `html5-qrcode`, `@ericblade/quagga2`

## Struktur File Penting

```text
.
├── app/
│   ├── Config/
│   │   ├── App.php                 # Base URL, timezone Asia/Jakarta, locale id
│   │   ├── Autoload.php            # Autoload helper (url, form, kasir)
│   │   ├── Filters.php             # Registrasi filter csrf, auth, role
│   │   ├── Pager.php               # Template pagination Bootstrap 5
│   │   ├── Routes.php              # Daftar seluruh route & pembatasan peran
│   │   └── Security.php            # Konfigurasi CSRF (session)
│   ├── Controllers/
│   │   ├── Auth.php                # Login, logout, redirect per peran
│   │   ├── Dashboard.php           # Dashboard pemilik & grafik 7 hari
│   │   ├── Products.php            # CRUD produk & validasi dual barcode
│   │   ├── Categories.php          # CRUD kategori produk
│   │   ├── Suppliers.php           # CRUD pemasok / sales
│   │   ├── Users.php               # CRUD akun pengguna
│   │   ├── Sales.php               # POS, API barcode, simpan, batal, struk 58 mm
│   │   ├── StockIns.php            # Stok masuk, tagihan tempo & pelunasan
│   │   ├── Expenses.php            # CRUD pengeluaran operasional
│   │   ├── CashClosings.php        # Tutup kas harian & penguncian tanggal
│   │   └── Reports.php             # Laporan omzet, laba kotor, terlaris, rekap kas
│   ├── Database/
│   │   ├── Migrations/
│   │   │   ├── 2026-12-24-000001_CreateKasirFelisyaTables.php
│   │   │   └── 2026-12-24-000002_AddBarcodeGrosirToProducts.php
│   │   └── Seeds/
│   │       └── InitialSeeder.php   # 2 akun, 4 kategori, 2 pemasok, 15 produk
│   ├── Filters/
│   │   ├── AuthFilter.php          # Proteksi halaman wajib login
│   │   └── RoleFilter.php          # Proteksi hak akses per peran (403)
│   ├── Helpers/
│   │   └── kasir_helper.php        # Helper rupiah(), tgl_indo(), label_metode_bayar()
│   ├── Models/                     # 10 model tabel beserta aturan validasi
│   └── Views/
│       ├── auth/                   # Halaman login
│       ├── layouts/                # Layout utama & sidebar responsif
│       ├── dashboard/              # Tampilan dashboard pemilik
│       ├── products/               # Daftar & form produk (scan USB + kamera)
│       ├── categories/             # Daftar & modal kategori
│       ├── suppliers/              # Daftar & modal pemasok
│       ├── users/                  # Daftar & modal pengguna
│       ├── sales/                  # POS, riwayat, detail, struk 58 mm
│       ├── stock_ins/              # Riwayat, tambah stok masuk, tagihan tempo, detail
│       ├── expenses/               # Daftar, tambah & ubah pengeluaran
│       ├── cash_closings/          # Form & rekap tutup kas harian
│       ├── reports/                # Laporan keuangan & tampilan cetak
│       ├── pagers/                 # Template pagination Bootstrap 5
│       └── errors/                 # Halaman 403 akses ditolak
├── docs/
│   └── SPESIFIKASI.md              # Ringkasan spesifikasi & aturan bisnis sistem
├── public/
│   ├── assets/js/barcode-helper.js # Engine pendamping Quagga2 + check digit 1D
│   └── index.php                   # Entry point aplikasi (document root)
├── composer.json
├── env                             # Template konfigurasi .env
└── spark                           # CLI CodeIgniter 4
```

## Cara Menjalankan di Komputer Lokal

### 1. Persyaratan
- PHP **8.2+** dengan ekstensi `intl`, `mbstring`, `mysqli`, dan `curl` aktif.
- MySQL / MariaDB (mis. dari **XAMPP**).
- **Composer** dan **Git**.

### 2. Clone & Pasang Dependensi
```powershell
git clone https://github.com/EkaHamdannn/uas-sistem-kasir-TIS.git
cd uas-sistem-kasir-TIS
composer install
```

### 3. Buat Database
Nyalakan **MySQL** di XAMPP, lalu buat database kosong di phpMyAdmin (atau CLI):
```sql
CREATE DATABASE db_kasir_felisya CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
```

### 4. Konfigurasi Environment (`.env`)
Salin file `env` menjadi `.env`, lalu sesuaikan nilainya:
```ini
CI_ENVIRONMENT = development

app.baseURL = 'http://localhost:8080/'
app.indexPage = ''
app.defaultLocale = 'id'
app.appTimezone = 'Asia/Jakarta'

database.default.hostname = localhost
database.default.database = db_kasir_felisya
database.default.username = root
database.default.password =
database.default.DBDriver = MySQLi
database.default.port = 3306
```
> Jangan commit file `.env` ke Git (sudah diabaikan oleh `.gitignore`).

### 5. Jalankan Migration & Seeder
```powershell
php spark migrate
php spark db:seed InitialSeeder
```
*(Jika `php` belum ada di PATH, gunakan `C:\xampp\php\php.exe spark ...`.)*

### 6. Jalankan Server Aplikasi
```powershell
php spark serve
```
Buka browser di **`http://localhost:8080`**.

## Akun Bawaan (Seeder)

| Peran | Username | Password |
|---|---|---|
| Pemilik | `pemilik` | `pemilik123` |
| Kasir | `kasir` | `kasir123` |

> **Penting:** segera ganti password bawaan sebelum aplikasi digunakan di lingkungan produksi/hosting.

## Catatan Deployment & Kamera HP

- Arahkan **document root** web server/hosting ke folder `public/`.
- Set `CI_ENVIRONMENT = production` dan `app.baseURL` sesuai domain di file `.env`.
- Browser ponsel **mewajibkan HTTPS** (atau `localhost`) agar fitur **Scan Kamera** dapat mengakses kamera belakang.
