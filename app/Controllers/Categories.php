<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ProductModel;

class Categories extends BaseController
{
    private CategoryModel $categoryModel;

    public function __construct()
    {
        $this->categoryModel = new CategoryModel();
    }

    public function index()
    {
        $keyword = trim((string) $this->request->getGet('q'));
        $builder = $this->categoryModel
            ->select('categories.*, COUNT(products.id) AS product_count')
            ->join('products', 'products.category_id = categories.id', 'left')
            ->groupBy('categories.id')
            ->orderBy('categories.nama', 'ASC');

        if ($keyword !== '') {
            $builder->like('categories.nama', $keyword);
        }

        return view('categories/index', [
            'title'      => 'Kategori Produk - Toko Felisya',
            'pageTitle'  => 'Kategori Produk',
            'categories' => $builder->paginate(12),
            'pager'      => $this->categoryModel->pager,
            'keyword'    => $keyword,
        ]);
    }

    public function store()
    {
        $data = ['nama' => trim((string) $this->request->getPost('nama'))];
        if (! $this->categoryModel->insert($data)) {
            return redirect()->back()->withInput()->with('errors', $this->categoryModel->errors());
        }

        return redirect()->to('/categories')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        if (! $this->categoryModel->find($id)) {
            return redirect()->to('/categories')->with('error', 'Kategori tidak ditemukan.');
        }

        $data = [
            'id'   => $id,
            'nama' => trim((string) $this->request->getPost('nama')),
        ];
        if (! $this->categoryModel->update($id, $data)) {
            return redirect()->back()->withInput()->with('errors', $this->categoryModel->errors());
        }

        return redirect()->to('/categories')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        if (! $this->categoryModel->find($id)) {
            return redirect()->to('/categories')->with('error', 'Kategori tidak ditemukan.');
        }

        $used = (new ProductModel())->where('category_id', $id)->countAllResults();
        if ($used > 0) {
            return redirect()->to('/categories')->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh ' . $used . ' produk.');
        }

        $this->categoryModel->delete($id);
        return redirect()->to('/categories')->with('success', 'Kategori berhasil dihapus.');
    }
}
