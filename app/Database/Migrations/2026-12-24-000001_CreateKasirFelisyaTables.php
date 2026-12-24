<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateKasirFelisyaTables extends Migration
{
    public function up(): void
    {
        // 1. users
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nama'          => ['type' => 'VARCHAR', 'constraint' => 100],
            'username'      => ['type' => 'VARCHAR', 'constraint' => 50],
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'role'          => ['type' => 'ENUM', 'constraint' => ['pemilik', 'kasir'], 'default' => 'kasir'],
            'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('username');
        $this->forge->createTable('users', true);

        // 2. categories
        $this->forge->addField([
            'id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nama' => ['type' => 'VARCHAR', 'constraint' => 100],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('nama');
        $this->forge->createTable('categories', true);

        // 3. suppliers
        $this->forge->addField([
            'id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nama'    => ['type' => 'VARCHAR', 'constraint' => 100],
            'telepon' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('suppliers', true);

        // 4. products
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'category_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'kode'          => ['type' => 'VARCHAR', 'constraint' => 30],
            'barcode'       => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'nama'          => ['type' => 'VARCHAR', 'constraint' => 150],
            'satuan'        => ['type' => 'VARCHAR', 'constraint' => 20],
            'harga_beli'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'harga_jual'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'satuan_grosir' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'isi_grosir'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'harga_grosir'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'stok'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'stok_minimum'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kode');
        $this->forge->addUniqueKey('barcode');
        $this->forge->addForeignKey('category_id', 'categories', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('products', true);

        // 5. sales
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'no_faktur'    => ['type' => 'VARCHAR', 'constraint' => 30],
            'tanggal'      => ['type' => 'DATETIME'],
            'total'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'metode_bayar' => ['type' => 'ENUM', 'constraint' => ['tunai', 'transfer', 'ewallet'], 'default' => 'tunai'],
            'bayar'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'kembalian'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'status'       => ['type' => 'ENUM', 'constraint' => ['selesai', 'batal'], 'default' => 'selesai'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('no_faktur');
        $this->forge->addKey('tanggal');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('sales', true);

        // 6. sale_details
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'sale_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'product_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'satuan'            => ['type' => 'VARCHAR', 'constraint' => 20],
            'isi'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'qty'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'harga_satuan'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'harga_beli_satuan' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'subtotal'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('sale_id', 'sales', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('sale_details', true);

        // 7. stock_ins
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'supplier_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'user_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'tanggal'       => ['type' => 'DATETIME'],
            'total'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'status_bayar'  => ['type' => 'ENUM', 'constraint' => ['lunas', 'tempo'], 'default' => 'lunas'],
            'metode_bayar'  => ['type' => 'ENUM', 'constraint' => ['tunai', 'transfer'], 'null' => true],
            'jatuh_tempo'   => ['type' => 'DATE', 'null' => true],
            'tanggal_lunas' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tanggal');
        $this->forge->addKey('tanggal_lunas');
        $this->forge->addKey('status_bayar');
        $this->forge->addForeignKey('supplier_id', 'suppliers', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('stock_ins', true);

        // 8. stock_in_details
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'stock_in_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'product_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'qty'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'harga_beli'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'subtotal'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('stock_in_id', 'stock_ins', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('stock_in_details', true);

        // 9. expenses
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'tanggal'    => ['type' => 'DATETIME'],
            'kategori'   => ['type' => 'VARCHAR', 'constraint' => 50],
            'keterangan' => ['type' => 'VARCHAR', 'constraint' => 255],
            'jumlah'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tanggal');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('expenses', true);

        // 10. cash_closings
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'tanggal'        => ['type' => 'DATE'],
            'modal_awal'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'kas_seharusnya' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'uang_fisik'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'selisih'        => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'disetor'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'catatan'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('tanggal');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('cash_closings', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('cash_closings', true);
        $this->forge->dropTable('expenses', true);
        $this->forge->dropTable('stock_in_details', true);
        $this->forge->dropTable('stock_ins', true);
        $this->forge->dropTable('sale_details', true);
        $this->forge->dropTable('sales', true);
        $this->forge->dropTable('products', true);
        $this->forge->dropTable('suppliers', true);
        $this->forge->dropTable('categories', true);
        $this->forge->dropTable('users', true);
    }
}
