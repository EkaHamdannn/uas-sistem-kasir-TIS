<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ProductModel;

class Products extends BaseController
{
    private ProductModel $productModel;
    private CategoryModel $categoryModel;

    public function __construct()
    {
        $this->productModel  = new ProductModel();
        $this->categoryModel = new CategoryModel();
    }

    public function index()
    {
        $keyword    = trim((string) $this->request->getGet('q'));
        $categoryId = (int) $this->request->getGet('category_id');
        $status     = (string) $this->request->getGet('status');
        $role       = (string) $this->session->get('role');

        $builder = $this->productModel->getWithCategory($keyword, $categoryId > 0 ? $categoryId : null, false);

        if ($role !== 'pemilik') {
            $builder->where('products.is_active', 1);
        } elseif ($status === 'aktif') {
            $builder->where('products.is_active', 1);
        } elseif ($status === 'nonaktif') {
            $builder->where('products.is_active', 0);
        }

        $products   = $builder->paginate(12);
        $pager      = $this->productModel->pager;
        $categories = $this->categoryModel->orderBy('nama', 'ASC')->findAll();

        // Tandai produk yang sudah pernah dipakai
        $usedMap = [];
        foreach ($products as $p) {
            $usedMap[$p['id']] = $this->productModel->isUsed((int) $p['id']);
        }

        return view('products/index', [
            'title'      => 'Data Produk - Toko Felisya',
            'pageTitle'  => $role === 'pemilik' ? 'Data Produk' : 'Lihat Produk & Stok',
            'products'   => $products,
            'pager'      => $pager,
            'categories' => $categories,
            'keyword'    => $keyword,
            'categoryId' => $categoryId,
            'status'     => $status,
            'usedMap'    => $usedMap,
        ]);
    }

    public function create()
    {
        return view('products/form', [
            'title'      => 'Tambah Produk - Toko Felisya',
            'pageTitle'  => 'Tambah Produk',
            'product'    => null,
            'categories' => $this->categoryModel->orderBy('nama', 'ASC')->findAll(),
            'action'     => site_url('products/store'),
        ]);
    }

    public function store()
    {
        $data = $this->collectProductInput();

        $grosirError = $this->validateGrosirFields($data);
        if ($grosirError !== null) {
            return redirect()->back()->withInput()->with('error', $grosirError);
        }

        $barcodeError = $this->validateUniqueBarcodes($data);
        if ($barcodeError !== null) {
            return redirect()->back()->withInput()->with('error', $barcodeError);
        }

        if (! $this->productModel->insert($data)) {
            return redirect()->back()->withInput()->with('errors', $this->productModel->errors());
        }

        return redirect()->to('/products')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        $product = $this->productModel->find($id);
        if (! $product) {
            return redirect()->to('/products')->with('error', 'Produk tidak ditemukan.');
        }

        return view('products/form', [
            'title'      => 'Ubah Produk - Toko Felisya',
            'pageTitle'  => 'Ubah Produk',
            'product'    => $product,
            'categories' => $this->categoryModel->orderBy('nama', 'ASC')->findAll(),
            'action'     => site_url('products/update/' . $id),
        ]);
    }

    public function update(int $id)
    {
        $product = $this->productModel->find($id);
        if (! $product) {
            return redirect()->to('/products')->with('error', 'Produk tidak ditemukan.');
        }

        $data       = $this->collectProductInput();
        $data['id'] = $id;

        $grosirError = $this->validateGrosirFields($data);
        if ($grosirError !== null) {
            return redirect()->back()->withInput()->with('error', $grosirError);
        }

        $barcodeError = $this->validateUniqueBarcodes($data, $id);
        if ($barcodeError !== null) {
            return redirect()->back()->withInput()->with('error', $barcodeError);
        }

        if (! $this->productModel->update($id, $data)) {
            return redirect()->back()->withInput()->with('errors', $this->productModel->errors());
        }

        return redirect()->to('/products')->with('success', 'Produk berhasil diperbarui.');
    }

    public function toggle(int $id)
    {
        $product = $this->productModel->find($id);
        if (! $product) {
            return redirect()->to('/products')->with('error', 'Produk tidak ditemukan.');
        }

        $newStatus = (int) $product['is_active'] === 1 ? 0 : 1;
        $this->productModel->skipValidation(true)->update($id, ['is_active' => $newStatus]);

        $msg = $newStatus === 1 ? 'Produk berhasil diaktifkan kembali.' : 'Produk berhasil dinonaktifkan.';
        return redirect()->to('/products')->with('success', $msg);
    }

    public function delete(int $id)
    {
        $product = $this->productModel->find($id);
        if (! $product) {
            return redirect()->to('/products')->with('error', 'Produk tidak ditemukan.');
        }

        if ($this->productModel->isUsed($id)) {
            $this->productModel->skipValidation(true)->update($id, ['is_active' => 0]);
            return redirect()->to('/products')->with('success', 'Produk sudah pernah dipakai dalam transaksi/stok masuk sehingga dinonaktifkan (bukan dihapus).');
        }

        $this->productModel->delete($id);
        return redirect()->to('/products')->with('success', 'Produk berhasil dihapus.');
    }

    private function collectProductInput(): array
    {
        $barcode       = trim((string) $this->request->getPost('barcode'));
        $barcodeGrosir = trim((string) $this->request->getPost('barcode_grosir'));
        $satuanGrosir  = trim((string) $this->request->getPost('satuan_grosir'));
        $isiGrosir     = trim((string) $this->request->getPost('isi_grosir'));
        $hargaGrosir   = trim((string) $this->request->getPost('harga_grosir'));

        return [
            'category_id'    => (string) $this->request->getPost('category_id'),
            'kode'           => strtoupper(trim((string) $this->request->getPost('kode'))),
            'barcode'        => $barcode === '' ? null : $barcode,
            'barcode_grosir' => $barcodeGrosir === '' ? null : $barcodeGrosir,
            'nama'           => trim((string) $this->request->getPost('nama')),
            'satuan'        => trim((string) $this->request->getPost('satuan')),
            'harga_beli'    => trim((string) $this->request->getPost('harga_beli')),
            'harga_jual'    => trim((string) $this->request->getPost('harga_jual')),
            'satuan_grosir' => $satuanGrosir === '' ? null : $satuanGrosir,
            'isi_grosir'    => $isiGrosir === '' ? null : $isiGrosir,
            'harga_grosir'  => $hargaGrosir === '' ? null : $hargaGrosir,
            'stok'          => trim((string) $this->request->getPost('stok')),
            'stok_minimum'  => trim((string) $this->request->getPost('stok_minimum')),
            'is_active'     => $this->request->getPost('is_active') === '0' ? 0 : 1,
        ];
    }

    private function validateGrosirFields(array $data): ?string
    {
        $filled = [
            $data['satuan_grosir'] !== null,
            $data['isi_grosir'] !== null,
            $data['harga_grosir'] !== null,
        ];

        $count = count(array_filter($filled));
        if ($count > 0 && $count < 3) {
            return 'Jika menggunakan harga grosir, isi lengkap satuan grosir, isi grosir, dan harga grosir.';
        }

        if ($data['barcode_grosir'] !== null && $count < 3) {
            return 'Untuk mengisi barcode grosir, lengkapi dulu satuan grosir, isi grosir, dan harga grosir.';
        }

        return null;
    }

    private function validateUniqueBarcodes(array $data, int $excludeId = 0): ?string
    {
        $bEceran = $data['barcode'];
        $bGrosir = $data['barcode_grosir'];

        if ($bEceran !== null && $bGrosir !== null && $bEceran === $bGrosir) {
            return 'Barcode eceran dan barcode grosir tidak boleh sama.';
        }

        if ($bEceran !== null) {
            $conflict = $this->productModel
                ->where('barcode_grosir', $bEceran)
                ->where('id !=', $excludeId)
                ->first();
            if ($conflict) {
                return 'Barcode eceran sudah dipakai sebagai barcode grosir pada produk "' . $conflict['nama'] . '".';
            }
        }

        if ($bGrosir !== null) {
            $conflict = $this->productModel
                ->where('barcode', $bGrosir)
                ->where('id !=', $excludeId)
                ->first();
            if ($conflict) {
                return 'Barcode grosir sudah dipakai sebagai barcode eceran pada produk "' . $conflict['nama'] . '".';
            }
        }

        return null;
    }
}
