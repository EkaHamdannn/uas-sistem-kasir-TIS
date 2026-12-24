<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table         = 'products';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'category_id',
        'kode',
        'barcode',
        'barcode_grosir',
        'nama',
        'satuan',
        'harga_beli',
        'harga_jual',
        'satuan_grosir',
        'isi_grosir',
        'harga_grosir',
        'stok',
        'stok_minimum',
        'is_active',
    ];

    protected $validationRules = [
        'id'            => 'permit_empty|is_natural_no_zero',
        'category_id'   => 'required|is_natural_no_zero|is_not_unique[categories.id]',
        'kode'          => 'required|max_length[30]|is_unique[products.kode,id,{id}]',
        'barcode'        => 'permit_empty|max_length[50]|is_unique[products.barcode,id,{id}]',
        'barcode_grosir' => 'permit_empty|max_length[50]|is_unique[products.barcode_grosir,id,{id}]',
        'nama'          => 'required|min_length[2]|max_length[150]',
        'satuan'        => 'required|max_length[20]',
        'harga_beli'    => 'required|is_natural',
        'harga_jual'    => 'required|is_natural_no_zero',
        'satuan_grosir' => 'permit_empty|max_length[20]',
        'isi_grosir'    => 'permit_empty|is_natural_no_zero',
        'harga_grosir'  => 'permit_empty|is_natural_no_zero',
        'stok'          => 'required|is_natural',
        'stok_minimum'  => 'required|is_natural',
        'is_active'     => 'permit_empty|in_list[0,1]',
    ];

    protected $validationMessages = [
        'category_id' => [
            'required'      => 'Kategori wajib dipilih.',
            'is_not_unique' => 'Kategori tidak ditemukan.',
        ],
        'kode' => [
            'required'  => 'Kode produk wajib diisi.',
            'is_unique' => 'Kode produk sudah digunakan.',
        ],
        'barcode' => [
            'is_unique' => 'Barcode eceran sudah digunakan produk lain.',
        ],
        'barcode_grosir' => [
            'is_unique' => 'Barcode grosir sudah digunakan produk lain.',
        ],
        'nama' => [
            'required' => 'Nama produk wajib diisi.',
        ],
        'satuan' => [
            'required' => 'Satuan eceran wajib diisi.',
        ],
        'harga_beli' => [
            'required'   => 'Harga beli wajib diisi.',
            'is_natural' => 'Harga beli tidak boleh negatif.',
        ],
        'harga_jual' => [
            'required'           => 'Harga jual wajib diisi.',
            'is_natural_no_zero' => 'Harga jual harus lebih dari 0.',
        ],
        'isi_grosir' => [
            'is_natural_no_zero' => 'Isi grosir harus lebih dari 0.',
        ],
        'harga_grosir' => [
            'is_natural_no_zero' => 'Harga grosir harus lebih dari 0.',
        ],
        'stok' => [
            'required'   => 'Stok wajib diisi.',
            'is_natural' => 'Stok tidak boleh negatif.',
        ],
        'stok_minimum' => [
            'required'   => 'Stok minimum wajib diisi.',
            'is_natural' => 'Stok minimum tidak boleh negatif.',
        ],
    ];

    public function getWithCategory(?string $keyword = null, ?int $categoryId = null, bool $onlyActive = false)
    {
        $builder = $this->select('products.*, categories.nama AS category_name')
            ->join('categories', 'categories.id = products.category_id', 'left');

        if ($onlyActive) {
            $builder->where('products.is_active', 1);
        }

        if ($keyword !== null && $keyword !== '') {
            $builder->groupStart()
                ->like('products.nama', $keyword)
                ->orLike('products.kode', $keyword)
                ->orLike('products.barcode', $keyword)
                ->orLike('products.barcode_grosir', $keyword)
                ->groupEnd();
        }

        if ($categoryId !== null && $categoryId > 0) {
            $builder->where('products.category_id', $categoryId);
        }

        return $builder->orderBy('products.nama', 'ASC');
    }

    public function isUsed(int $productId): bool
    {
        $db = $this->db;
        $inSales = $db->table('sale_details')->where('product_id', $productId)->countAllResults();
        if ($inSales > 0) {
            return true;
        }
        $inStockIns = $db->table('stock_in_details')->where('product_id', $productId)->countAllResults();
        return $inStockIns > 0;
    }

    public function getLowStockProducts(int $limit = 20): array
    {
        return $this->select('products.*, categories.nama AS category_name')
            ->join('categories', 'categories.id = products.category_id', 'left')
            ->where('products.is_active', 1)
            ->where('products.stok <= products.stok_minimum', null, false)
            ->orderBy('products.stok', 'ASC')
            ->findAll($limit);
    }
}
