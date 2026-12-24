<?php

namespace App\Controllers;

use App\Models\StockInModel;
use App\Models\SupplierModel;

class Suppliers extends BaseController
{
    private SupplierModel $supplierModel;

    public function __construct()
    {
        $this->supplierModel = new SupplierModel();
    }

    public function index()
    {
        $keyword = trim((string) $this->request->getGet('q'));
        $builder = $this->supplierModel
            ->select('suppliers.*, COUNT(stock_ins.id) AS stock_in_count')
            ->join('stock_ins', 'stock_ins.supplier_id = suppliers.id', 'left')
            ->groupBy('suppliers.id')
            ->orderBy('suppliers.nama', 'ASC');

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('suppliers.nama', $keyword)
                ->orLike('suppliers.telepon', $keyword)
                ->groupEnd();
        }

        return view('suppliers/index', [
            'title'     => 'Data Pemasok - Toko Felisya',
            'pageTitle' => 'Data Pemasok / Sales',
            'suppliers' => $builder->paginate(12),
            'pager'     => $this->supplierModel->pager,
            'keyword'   => $keyword,
        ]);
    }

    public function store()
    {
        $telepon = trim((string) $this->request->getPost('telepon'));
        $data    = [
            'nama'    => trim((string) $this->request->getPost('nama')),
            'telepon' => $telepon === '' ? null : $telepon,
        ];

        if (! $this->supplierModel->insert($data)) {
            return redirect()->back()->withInput()->with('errors', $this->supplierModel->errors());
        }

        return redirect()->to('/suppliers')->with('success', 'Pemasok berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        if (! $this->supplierModel->find($id)) {
            return redirect()->to('/suppliers')->with('error', 'Pemasok tidak ditemukan.');
        }

        $telepon = trim((string) $this->request->getPost('telepon'));
        $data    = [
            'nama'    => trim((string) $this->request->getPost('nama')),
            'telepon' => $telepon === '' ? null : $telepon,
        ];

        if (! $this->supplierModel->update($id, $data)) {
            return redirect()->back()->withInput()->with('errors', $this->supplierModel->errors());
        }

        return redirect()->to('/suppliers')->with('success', 'Pemasok berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        if (! $this->supplierModel->find($id)) {
            return redirect()->to('/suppliers')->with('error', 'Pemasok tidak ditemukan.');
        }

        $used = (new StockInModel())->where('supplier_id', $id)->countAllResults();
        if ($used > 0) {
            return redirect()->to('/suppliers')->with('error', 'Pemasok tidak dapat dihapus karena memiliki ' . $used . ' riwayat stok masuk.');
        }

        $this->supplierModel->delete($id);
        return redirect()->to('/suppliers')->with('success', 'Pemasok berhasil dihapus.');
    }
}
