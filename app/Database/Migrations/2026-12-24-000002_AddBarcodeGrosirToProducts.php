<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBarcodeGrosirToProducts extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('barcode_grosir', 'products')) {
            $this->forge->addColumn('products', [
                'barcode_grosir' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                    'after'      => 'barcode',
                ],
            ]);
            $this->db->query('CREATE UNIQUE INDEX products_barcode_grosir_unique ON products (barcode_grosir)');
        }
    }

    public function down(): void
    {
        if ($this->db->fieldExists('barcode_grosir', 'products')) {
            $this->db->query('DROP INDEX products_barcode_grosir_unique ON products');
            $this->forge->dropColumn('products', 'barcode_grosir');
        }
    }
}
