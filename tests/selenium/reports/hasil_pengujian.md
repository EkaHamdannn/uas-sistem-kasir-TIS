# Laporan Pengujian Otomatis Black-Box (Selenium)

- **Aplikasi**: Sistem Informasi Kasir dan Penjualan Toko Felisya
- **Waktu Pengujian**: 25 Dec 2026 19:10:55 WIB
- **Metode**: Black Box Testing otomatis menggunakan Selenium 4 (Chrome, emulasi ponsel Chrome, Microsoft Edge)
- **Tanggal Transaksi Uji**: 2026-12-25 (seragam untuk seluruh alur stok masuk, penjualan, pengeluaran, pelunasan, dan tutup kas)
- **Total Skenario**: 27 | **Lulus (PASS)**: 27 | **Gagal (FAIL)**: 0
- **Persentase Keberhasilan**: **100.0%** (27/27)
- **Total Durasi**: 56.19 detik

## Tabel Hasil Pengujian

| ID | Modul | Browser | Skenario | Hasil Diharapkan | Hasil Aktual | Status | Durasi | Bukti |
|---|---|---|---|---|---|---|---:|---|
| TC-02 | Autentikasi & Akses | Chrome | Password salah | Muncul pesan gagal | Muncul pesan: "Username atau password salah." | **PASS** | 1.91s | [TC-02.png](../screenshots/TC-02.png) |
| TC-01 | Autentikasi & Akses | Chrome | Login data benar (pemilik) | Masuk dashboard | Berhasil masuk ke http://localhost:8080/dashboard ("Dashboard Pemilik") | **PASS** | 1.94s | [TC-01.png](../screenshots/TC-01.png) |
| TC-03 | Autentikasi & Akses | Chrome | Kasir membuka URL menu pemilik | Akses ditolak | Akses kasir ke /reports ditolak dengan halaman 403 - Akses Ditolak | **PASS** | 3.23s | [TC-03.png](../screenshots/TC-03.png) |
| TC-04 | Data Master Produk | Chrome | Tambah produk valid | Produk tersimpan | Produk tersimpan (id=34): "Produk berhasil ditambahkan." | **PASS** | 2.83s | [TC-04.png](../screenshots/TC-04.png) |
| TC-05 | Data Master Produk | Chrome | Kode produk ganda | Ditolak | Ditolak (jumlah baris=1): "Periksa kembali input Anda: Kode produk sudah digunakan." | **PASS** | 1.42s | [TC-05.png](../screenshots/TC-05.png) |
| TC-06 | Data Master Produk | Chrome | Harga negatif (validasi server) | Ditolak | Validasi server menolak harga negatif: "Periksa kembali input Anda: Harga jual harus lebih dari 0." | **PASS** | 1.43s | [TC-06.png](../screenshots/TC-06.png) |
| TC-07 | Data Master Produk | Chrome | Ubah harga jual | Harga baru dipakai di kasir | Harga baru tampil di kasir: "Produk Uji Selenium Rp 2.000 Stok: 20 Grosir: Rp 14.000/renceng" | **PASS** | 2.65s | [TC-07.png](../screenshots/TC-07.png) |
| TC-08 | Stok Masuk & Tempo | Chrome | Stok masuk 10 unit | Stok bertambah 10 | Stok bertambah dari 20 menjadi 30 pcs (tanggal 2026-12-25) | **PASS** | 2.26s | [TC-08.png](../screenshots/TC-08.png) |
| TC-21 | Stok Masuk & Tempo | Chrome | Stok masuk secara tempo | Stok bertambah, kas tidak berkurang | Stok=35 pcs, faktur tempo #22, pembayaran sales tetap Rp 11.000: True | **PASS** | 2.23s | [TC-21.png](../screenshots/TC-21.png) |
| TC-22 | Stok Masuk & Tempo | Chrome | Lunasi tagihan tempo | Status lunas; jika tunai, kas berkurang | Tagihan #22 status=lunas, tanggal_lunas=2026-12-25 19:11:23 | **PASS** | 1.41s | [TC-22.png](../screenshots/TC-22.png) |
| TC-09 | Transaksi POS & Struk | Chrome | Jual 2 unit (1 produk) tunai | Total dan kembalian benar | Faktur TRX-20261225-0004: total=Rp 4.000. bayar=Rp 10.000. kembalian=Rp 6.000 | **PASS** | 2.55s | [TC-09.png](../screenshots/TC-09.png) |
| TC-13 | Transaksi POS & Struk | Chrome | Transaksi tersimpan | Stok berkurang | Stok otomatis berkurang dari 35 menjadi 33 pcs setelah jual 2 pcs | **PASS** | 0.65s | [TC-13.png](../screenshots/TC-13.png) |
| TC-14 | Transaksi POS & Struk | Chrome | Cetak struk | Isi sama dengan transaksi | Struk 58 mm memuat faktur TRX-20261225-0004, item, total Rp 4.000 & kembalian Rp 6.000 | **PASS** | 0.46s | [TC-14.png](../screenshots/TC-14.png) |
| TC-10 | Transaksi POS & Struk | Chrome | Jual 1 renceng | Harga grosir dipakai, stok berkurang sesuai isi | Harga grosir=Rp 14.000 (DANA/E-Wallet), stok berkurang 10 pcs (33->23) | **PASS** | 2.35s | [TC-10.png](../screenshots/TC-10.png) |
| TC-23 | Transaksi POS & Struk | Chrome | Simulasi input barcode grosir + Enter (bukan alat scanner fisik) | Otomatis masuk satuan grosir & harga grosir | Scan barcode grosir otomatis masuk satuan="grosir". total=Rp 14.000 | "Produk Uji Selenium (GROSIR / renceng) ditambahkan (qty: 1)." | **PASS** | 1.17s | [TC-23.png](../screenshots/TC-23.png) |
| TC-11 | Transaksi POS & Struk | Chrome | Jumlah melebihi stok | Ditolak | Transaksi ditolak: "Stok "Produk Uji Selenium" tidak cukup. Tersedia: 23 pcs, dibutuhkan: 50 pcs." | **PASS** | 2.06s | [TC-11.png](../screenshots/TC-11.png) |
| TC-12 | Transaksi POS & Struk | Chrome | Uang bayar kurang | Ditolak | Transaksi ditolak: "Nominal bayar kurang. Total belanja Rp 2.000, dibayar Rp 500." | **PASS** | 1.65s | [TC-12.png](../screenshots/TC-12.png) |
| TC-15 | Transaksi POS & Struk | Chrome | Batalkan transaksi | Status batal, stok kembali | Status=batal, stok kembali 23->33 pcs | "Transaksi TRX-20261225-0005 berhasil dibatalkan dan stok produk telah dikembalikan." | **PASS** | 1.45s | [TC-15.png](../screenshots/TC-15.png) |
| TC-16 | Pengeluaran & Tutup Kas | Chrome | Catat pengeluaran | Masuk rekap kas | Pengeluaran Rp 10.000 tanggal 2026-12-25 tersimpan dan masuk daftar | **PASS** | 1.62s | [TC-16.png](../screenshots/TC-16.png) |
| TC-17 | Pengeluaran & Tutup Kas | Chrome | Tutup kas (semua komponen rumus) | Kas seharusnya dan selisih benar | modal=Rp 100.000 + tunai=Rp 30.000 - bayar_sales=Rp 16.000 - pengeluaran=Rp 10.000 => kas_seharusnya=Rp 104.000, fisik=Rp 103.500, selisih=Rp -500 | **PASS** | 1.68s | [TC-17.png](../screenshots/TC-17.png) |
| TC-18 | Pengeluaran & Tutup Kas | Chrome | Transaksi setelah kas ditutup | Ditolak | Halaman POS terkunci & tombol simpan nonaktif: "Kas hari ini sudah ditutup! Transaksi penjualan baru tidak dapat disimpan untuk tanggal 25 Des 2026." | **PASS** | 0.56s | [TC-18.png](../screenshots/TC-18.png) |
| TC-19 | Laporan | Chrome | Filter laporan per tanggal | Hanya data periode itu | Filter periode 2026-12-25 hanya menampilkan transaksi selesai hari ini (omzet Rp 4.000) | **PASS** | 0.56s | [TC-19.png](../screenshots/TC-19.png) |
| TC-24 | Data Master Lainnya | Chrome | Kelola pengguna: tambah, ubah, nonaktifkan (KF-02) | Perubahan tersimpan dan status nonaktif | Tambah -> ubah nama (Kasir Uji Diubah) -> nonaktifkan (is_active=0) berhasil | **PASS** | 3.52s | [TC-24.png](../screenshots/TC-24.png) |
| TC-25 | Data Master Lainnya | Chrome | Kelola kategori: tambah, ubah, hapus (KF-03) | Kategori tersimpan, berubah, lalu terhapus | Tambah -> ubah (Kategori Uji Selenium Ubah) -> hapus (sisa=0) berhasil | **PASS** | 3.42s | [TC-25.png](../screenshots/TC-25.png) |
| TC-26 | Data Master Lainnya | Chrome | Kelola pemasok: tambah, ubah, hapus (KF-04) | Pemasok tersimpan, berubah, lalu terhapus | Tambah -> ubah (Pemasok Uji Selenium Ubah) -> hapus (sisa=0) berhasil | **PASS** | 3.53s | [TC-26.png](../screenshots/TC-26.png) |
| TC-20a | Kompatibilitas | Chrome (Emulasi Ponsel) | Emulasi layar ponsel (Chrome 390×844) | Tampilan dan fungsi berjalan | Tampilan mobile 390x844 rapi (menu offcanvas=True, tombol Scan Kamera=True, tanpa horizontal overflow=True) | **PASS** | 5.36s | [TC-20_mobile.png](../screenshots/TC-20_mobile.png) |
| TC-20b | Kompatibilitas | Microsoft Edge | Buka di Microsoft Edge | Tampilan dan fungsi berjalan | Dashboard, grafik penjualan & navigasi berjalan normal di Microsoft Edge | **PASS** | 2.29s | [TC-20_edge.png](../screenshots/TC-20_edge.png) |

## Analisis per Modul

| Modul | Lulus | Gagal | Total | Persentase |
|---|---:|---:|---:|---:|
| Autentikasi & Akses | 3 | 0 | 3 | 100% |
| Data Master Produk | 4 | 0 | 4 | 100% |
| Stok Masuk & Tempo | 3 | 0 | 3 | 100% |
| Transaksi POS & Struk | 8 | 0 | 8 | 100% |
| Pengeluaran & Tutup Kas | 3 | 0 | 3 | 100% |
| Laporan | 1 | 0 | 1 | 100% |
| Data Master Lainnya | 3 | 0 | 3 | 100% |
| Kompatibilitas | 2 | 0 | 2 | 100% |

## Ringkasan & Tindak Lanjut

> **Persentase Keberhasilan: 100.0% (27/27 PASS)**  
> Seluruh 27 skenario uji otomatis berjalan sesuai hasil yang diharapkan (100.0% PASS). Hasil ini perlu dilengkapi uji coba langsung (UAT) bersama pengguna di Toko Felisya, termasuk kamera ponsel asli dan scanner USB fisik.

### Catatan & Rekomendasi
- Seluruh skenario otomatis lulus (100.0% PASS). Lanjutkan ke uji coba UAT langsung bersama narasumber di Toko Felisya.
- Catatan metodologi: TC-20a menggunakan emulasi layar ponsel di Chrome (390×844) dan TC-23 menggunakan simulasi input keyboard barcode + Enter (bukan alat scanner USB/kamera fisik). Keduanya tetap perlu diverifikasi langsung pada perangkat asli saat UAT.
- Sebelum deployment ke hosting: set CI_ENVIRONMENT=production, aktifkan HTTPS (wajib agar kamera HP diizinkan browser), dan ganti password default akun seeder.
