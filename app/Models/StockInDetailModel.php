<?php

namespace App\Models;

use CodeIgniter\Model;

class StockInDetailModel extends Model
{
    protected $table         = 'stock_in_details';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'stock_in_id',
        'product_id',
        'qty',
        'harga_beli',
        'subtotal',
    ];

    protected $validationRules = [
        'stock_in_id' => 'required|is_natural_no_zero',
        'product_id'  => 'required|is_natural_no_zero',
        'qty'         => 'required|is_natural_no_zero',
        'harga_beli'  => 'required|is_natural',
        'subtotal'    => 'required|is_natural',
    ];

    public function getByStockInId(int $stockInId): array
    {
        return $this->select('stock_in_details.*, products.nama AS product_name, products.kode AS product_code, products.satuan')
            ->join('products', 'products.id = stock_in_details.product_id', 'left')
            ->where('stock_in_details.stock_in_id', $stockInId)
            ->findAll();
    }
}
