<?php

namespace App\Models;

use CodeIgniter\Model;

class SaleDetailModel extends Model
{
    protected $table         = 'sale_details';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'sale_id',
        'product_id',
        'satuan',
        'isi',
        'qty',
        'harga_satuan',
        'harga_beli_satuan',
        'subtotal',
    ];

    protected $validationRules = [
        'sale_id'           => 'required|is_natural_no_zero',
        'product_id'        => 'required|is_natural_no_zero',
        'satuan'            => 'required|max_length[20]',
        'isi'               => 'required|is_natural_no_zero',
        'qty'               => 'required|is_natural_no_zero',
        'harga_satuan'      => 'required|is_natural',
        'harga_beli_satuan' => 'required|is_natural',
        'subtotal'          => 'required|is_natural',
    ];

    public function getBySaleId(int $saleId): array
    {
        return $this->select('sale_details.*, products.nama AS product_name, products.kode AS product_code')
            ->join('products', 'products.id = sale_details.product_id', 'left')
            ->where('sale_details.sale_id', $saleId)
            ->findAll();
    }
}
