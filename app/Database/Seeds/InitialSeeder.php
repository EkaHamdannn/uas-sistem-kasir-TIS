<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class InitialSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Users (1 pemilik, 1 kasir)
        $users = [
            [
                'nama'          => 'Pemilik Toko Felisya',
                'username'      => 'pemilik',
                'password_hash' => password_hash('pemilik123', PASSWORD_DEFAULT),
                'role'          => 'pemilik',
                'is_active'     => 1,
            ],
            [
                'nama'          => 'Riske Eka',
                'username'      => 'kasir',
                'password_hash' => password_hash('kasir123', PASSWORD_DEFAULT),
                'role'          => 'kasir',
                'is_active'     => 1,
            ],
        ];
        foreach ($users as $u) {
            if (! $this->db->table('users')->where('username', $u['username'])->get()->getRow()) {
                $this->db->table('users')->insert($u);
            }
        }

        // 2. Categories (4 kategori)
        $categoryNames = ['Minuman Serbuk', 'Mi Instan', 'Makanan Ringan', 'Rokok & Kebutuhan'];
        $categoryIds   = [];
        foreach ($categoryNames as $name) {
            $row = $this->db->table('categories')->where('nama', $name)->get()->getRowArray();
            if (! $row) {
                $this->db->table('categories')->insert(['nama' => $name]);
                $categoryIds[$name] = (int) $this->db->insertID();
            } else {
                $categoryIds[$name] = (int) $row['id'];
            }
        }

        // 3. Suppliers (2 pemasok contoh)
        $suppliers = [
            ['nama' => 'Sales Indofood Pacitan', 'telepon' => '081234567890'],
            ['nama' => 'Distributor Mayora & Kapal Api', 'telepon' => '085678901234'],
        ];
        foreach ($suppliers as $s) {
            if (! $this->db->table('suppliers')->where('nama', $s['nama'])->get()->getRow()) {
                $this->db->table('suppliers')->insert($s);
            }
        }

        // 4. Products (15 produk contoh)
        $products = [
            // Minuman Serbuk (ada harga grosir per renceng)
            [
                'category_id'   => $categoryIds['Minuman Serbuk'],
                'kode'          => 'MNM-001',
                'barcode'       => '8991002101011',
                'nama'          => 'Energen Cokelat',
                'satuan'        => 'sachet',
                'harga_beli'    => 1700,
                'harga_jual'    => 2000,
                'satuan_grosir' => 'renceng',
                'isi_grosir'    => 10,
                'harga_grosir'  => 18500,
                'stok'          => 80,
                'stok_minimum'  => 20,
                'is_active'     => 1,
            ],
            [
                'category_id'   => $categoryIds['Minuman Serbuk'],
                'kode'          => 'MNM-002',
                'barcode'       => '8991002101028',
                'nama'          => 'Kapal Api Special Mix',
                'satuan'        => 'sachet',
                'harga_beli'    => 1200,
                'harga_jual'    => 1500,
                'satuan_grosir' => 'renceng',
                'isi_grosir'    => 10,
                'harga_grosir'  => 13500,
                'stok'          => 100,
                'stok_minimum'  => 20,
                'is_active'     => 1,
            ],
            [
                'category_id'   => $categoryIds['Minuman Serbuk'],
                'kode'          => 'MNM-003',
                'barcode'       => '8991002101035',
                'nama'          => 'Top Coffee Susu',
                'satuan'        => 'sachet',
                'harga_beli'    => 1300,
                'harga_jual'    => 1700,
                'satuan_grosir' => 'renceng',
                'isi_grosir'    => 10,
                'harga_grosir'  => 15000,
                'stok'          => 15, // stok menipis
                'stok_minimum'  => 20,
                'is_active'     => 1,
            ],
            [
                'category_id'   => $categoryIds['Minuman Serbuk'],
                'kode'          => 'MNM-004',
                'barcode'       => '8991002101042',
                'nama'          => 'Nutrisari Jeruk Peras',
                'satuan'        => 'sachet',
                'harga_beli'    => 1100,
                'harga_jual'    => 1500,
                'satuan_grosir' => 'renceng',
                'isi_grosir'    => 10,
                'harga_grosir'  => 13000,
                'stok'          => 50,
                'stok_minimum'  => 15,
                'is_active'     => 1,
            ],

            // Mi Instan
            [
                'category_id'   => $categoryIds['Mi Instan'],
                'kode'          => 'MI-001',
                'barcode'       => '089686010947',
                'nama'          => 'Indomie Goreng Original',
                'satuan'        => 'bks',
                'harga_beli'    => 2800,
                'harga_jual'    => 3500,
                'satuan_grosir' => 'dus',
                'isi_grosir'    => 40,
                'harga_grosir'  => 120000,
                'stok'          => 120,
                'stok_minimum'  => 25,
                'is_active'     => 1,
            ],
            [
                'category_id'   => $categoryIds['Mi Instan'],
                'kode'          => 'MI-002',
                'barcode'       => '8998866200318',
                'nama'          => 'Mie Sedaap Goreng',
                'satuan'        => 'bks',
                'harga_beli'    => 2700,
                'harga_jual'    => 3500,
                'satuan_grosir' => 'dus',
                'isi_grosir'    => 40,
                'harga_grosir'  => 116000,
                'stok'          => 60,
                'stok_minimum'  => 20,
                'is_active'     => 1,
            ],
            [
                'category_id'   => $categoryIds['Mi Instan'],
                'kode'          => 'MI-003',
                'barcode'       => '089686041019',
                'nama'          => 'Indomie Soto Mie',
                'satuan'        => 'bks',
                'harga_beli'    => 2700,
                'harga_jual'    => 3500,
                'satuan_grosir' => null,
                'isi_grosir'    => null,
                'harga_grosir'  => null,
                'stok'          => 8, // stok menipis
                'stok_minimum'  => 15,
                'is_active'     => 1,
            ],
            [
                'category_id'   => $categoryIds['Mi Instan'],
                'kode'          => 'MI-004',
                'barcode'       => '8998866200325',
                'nama'          => 'Mie Sedaap Kuah Ayam Bawang',
                'satuan'        => 'bks',
                'harga_beli'    => 2600,
                'harga_jual'    => 3200,
                'satuan_grosir' => null,
                'isi_grosir'    => null,
                'harga_grosir'  => null,
                'stok'          => 40,
                'stok_minimum'  => 10,
                'is_active'     => 1,
            ],

            // Makanan Ringan
            [
                'category_id'   => $categoryIds['Makanan Ringan'],
                'kode'          => 'SNK-001',
                'barcode'       => '8996001300107',
                'nama'          => 'Nextar Brownies Cokelat',
                'satuan'        => 'pcs',
                'harga_beli'    => 1600,
                'harga_jual'    => 2000,
                'satuan_grosir' => 'pak',
                'isi_grosir'    => 10,
                'harga_grosir'  => 18500,
                'stok'          => 50,
                'stok_minimum'  => 10,
                'is_active'     => 1,
            ],
            [
                'category_id'   => $categoryIds['Makanan Ringan'],
                'kode'          => 'SNK-002',
                'barcode'       => '8996001300114',
                'nama'          => 'Beng-Beng Regular',
                'satuan'        => 'pcs',
                'harga_beli'    => 2000,
                'harga_jual'    => 2500,
                'satuan_grosir' => null,
                'isi_grosir'    => null,
                'harga_grosir'  => null,
                'stok'          => 40,
                'stok_minimum'  => 10,
                'is_active'     => 1,
            ],
            [
                'category_id'   => $categoryIds['Makanan Ringan'],
                'kode'          => 'SNK-003',
                'barcode'       => null,
                'nama'          => 'Chitato Sapi Panggang Kecil',
                'satuan'        => 'bks',
                'harga_beli'    => 2400,
                'harga_jual'    => 3000,
                'satuan_grosir' => null,
                'isi_grosir'    => null,
                'harga_grosir'  => null,
                'stok'          => 25,
                'stok_minimum'  => 8,
                'is_active'     => 1,
            ],
            [
                'category_id'   => $categoryIds['Makanan Ringan'],
                'kode'          => 'SNK-004',
                'barcode'       => null,
                'nama'          => 'Roma Kelapa 300g',
                'satuan'        => 'bks',
                'harga_beli'    => 9500,
                'harga_jual'    => 11500,
                'satuan_grosir' => null,
                'isi_grosir'    => null,
                'harga_grosir'  => null,
                'stok'          => 12,
                'stok_minimum'  => 5,
                'is_active'     => 1,
            ],

            // Rokok & Kebutuhan
            [
                'category_id'   => $categoryIds['Rokok & Kebutuhan'],
                'kode'          => 'RKK-001',
                'barcode'       => '8991906101015',
                'nama'          => 'Surya 16',
                'satuan'        => 'bks',
                'harga_beli'    => 33000,
                'harga_jual'    => 36000,
                'satuan_grosir' => null,
                'isi_grosir'    => null,
                'harga_grosir'  => null,
                'stok'          => 20,
                'stok_minimum'  => 5,
                'is_active'     => 1,
            ],
            [
                'category_id'   => $categoryIds['Rokok & Kebutuhan'],
                'kode'          => 'RKK-002',
                'barcode'       => null,
                'nama'          => 'Telur Ayam Negeri (kg)',
                'satuan'        => 'kg',
                'harga_beli'    => 26000,
                'harga_jual'    => 29000,
                'satuan_grosir' => null,
                'isi_grosir'    => null,
                'harga_grosir'  => null,
                'stok'          => 4, // stok menipis
                'stok_minimum'  => 5,
                'is_active'     => 1,
            ],
            [
                'category_id'   => $categoryIds['Rokok & Kebutuhan'],
                'kode'          => 'RKK-003',
                'barcode'       => '8998888111222',
                'nama'          => 'Air Mineral 600ml',
                'satuan'        => 'botol',
                'harga_beli'    => 2200,
                'harga_jual'    => 3000,
                'satuan_grosir' => 'dus',
                'isi_grosir'    => 24,
                'harga_grosir'  => 58000,
                'stok'          => 48,
                'stok_minimum'  => 12,
                'is_active'     => 1,
            ],
        ];

        foreach ($products as $p) {
            if (! $this->db->table('products')->where('kode', $p['kode'])->get()->getRow()) {
                $this->db->table('products')->insert($p);
            }
        }
    }
}
