Aplikasi: Sistem Informasi Kasir dan Penjualan Toko Felisya.
Stack: CodeIgniter 4, MySQL, Bootstrap 5. Antarmuka berbahasa Indonesia.

Peran:
- pemilik: semua menu.
- kasir: transaksi, lihat produk, stok masuk, pengeluaran, tutup kas.

Tabel (semua punya id INT UNSIGNED auto increment):
users(nama, username unik, password_hash, role[pemilik,kasir], is_active)
categories(nama unik)
suppliers(nama, telepon null)
products(category_id FK, kode unik, barcode null unik, barcode_grosir null unik, nama, satuan, harga_beli,
  harga_jual, satuan_grosir null, isi_grosir null, harga_grosir null, stok,
  stok_minimum, is_active)
sales(user_id FK, no_faktur unik, tanggal, total, metode_bayar[tunai,transfer,ewallet],
  bayar, kembalian, status[selesai,batal])
sale_details(sale_id FK, product_id FK, satuan, isi, qty, harga_satuan, harga_beli_satuan, subtotal)
stock_ins(supplier_id FK null, user_id FK, tanggal, total, status_bayar[lunas,tempo],
  metode_bayar[tunai,transfer] null, jatuh_tempo null, tanggal_lunas null)
stock_in_details(stock_in_id FK, product_id FK, qty, harga_beli, subtotal)
expenses(user_id FK, tanggal, kategori, keterangan, jumlah)
cash_closings(user_id FK, tanggal unik, modal_awal, kas_seharusnya, uang_fisik,
  selisih, disetor, catatan)

Aturan:
- Uang disimpan sebagai integer rupiah.
- Harga, total, dan kembalian dihitung di server, jangan percaya nilai dari browser.
- stok dan harga_jual dalam satuan eceran. harga_grosir adalah harga per satuan grosir
  (misal 1 renceng). Kasir memilih satuan; stok berkurang qty x isi (eceran: isi = 1).
- metode_bayar ewallet ditampilkan sebagai DANA/E-Wallet.
- Pembelian tempo dilunasi sekali penuh. Tampilkan peringatan jatuh tempo.
- Tampilan harus simpel dan mudah dipakai.
- Stok tidak boleh negatif. Simpan penjualan dan ubah stok dalam satu transaksi
  database dengan penguncian baris.
- kas_seharusnya = modal_awal + penjualan tunai berstatus selesai
  - pembayaran tunai ke sales berdasarkan tanggal_lunas - pengeluaran.
- selisih = uang_fisik - kas_seharusnya. disetor tidak boleh melebihi uang_fisik.
- Setelah kas ditutup, data tanggal itu tidak bisa ditambah atau diubah.
- Hanya pemilik yang boleh membatalkan transaksi; stok dikembalikan.
- Produk yang sudah pernah dipakai dinonaktifkan, bukan dihapus.
