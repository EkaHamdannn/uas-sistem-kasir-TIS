<?php

namespace App\Controllers;

use App\Models\CashClosingModel;
use App\Models\ProductModel;
use App\Models\StockInDetailModel;
use App\Models\StockInModel;
use App\Models\SupplierModel;

class StockIns extends BaseController
{
    private StockInModel $stockInModel;
    private StockInDetailModel $detailModel;
    private ProductModel $productModel;
    private SupplierModel $supplierModel;
    private CashClosingModel $closingModel;

    public function __construct()
    {
        $this->stockInModel  = new StockInModel();
        $this->detailModel   = new StockInDetailModel();
        $this->productModel  = new ProductModel();
        $this->supplierModel = new SupplierModel();
        $this->closingModel  = new CashClosingModel();
    }

    public function index()
    {
        $status = (string) $this->request->getGet('status');
        $start  = trim((string) $this->request->getGet('start'));
        $end    = trim((string) $this->request->getGet('end'));

        $builder = $this->stockInModel
            ->select('stock_ins.*, suppliers.nama AS supplier_name, users.nama AS user_name')
            ->join('suppliers', 'suppliers.id = stock_ins.supplier_id', 'left')
            ->join('users', 'users.id = stock_ins.user_id', 'left')
            ->orderBy('stock_ins.tanggal', 'DESC')
            ->orderBy('stock_ins.id', 'DESC');

        if (in_array($status, ['lunas', 'tempo'], true)) {
            $builder->where('stock_ins.status_bayar', $status);
        }
        if ($start !== '') {
            $builder->where('DATE(stock_ins.tanggal) >=', $start);
        }
        if ($end !== '') {
            $builder->where('DATE(stock_ins.tanggal) <=', $end);
        }

        return view('stock_ins/index', [
            'title'      => 'Stok Masuk - Toko Felisya',
            'pageTitle'  => 'Riwayat Stok Masuk',
            'stockIns'   => $builder->paginate(12),
            'pager'      => $this->stockInModel->pager,
            'status'     => $status,
            'start'      => $start,
            'end'        => $end,
            'tempoAlert' => $this->stockInModel->countOverdueAndSoon(3),
        ]);
    }

    public function create()
    {
        return view('stock_ins/create', [
            'title'     => 'Catat Stok Masuk - Toko Felisya',
            'pageTitle' => 'Catat Stok Masuk Baru',
            'suppliers' => $this->supplierModel->orderBy('nama', 'ASC')->findAll(),
            'products'  => $this->productModel->where('is_active', 1)->orderBy('nama', 'ASC')->findAll(),
            'isClosed'  => $this->closingModel->isDateClosed(date('Y-m-d')),
        ]);
    }

    public function store()
    {
        $tanggalInput = trim((string) $this->request->getPost('tanggal'));
        $dateOnly     = $tanggalInput !== '' ? date('Y-m-d', strtotime($tanggalInput)) : date('Y-m-d');
        $tanggal      = $dateOnly . ' ' . date('H:i:s');

        if ($this->closingModel->isDateClosed($dateOnly)) {
            return redirect()->back()->withInput()->with('error', 'Kas tanggal ' . tgl_indo($dateOnly) . ' sudah ditutup. Data stok masuk tidak dapat ditambahkan.');
        }

        $supplierId  = (int) $this->request->getPost('supplier_id');
        $statusBayar = (string) $this->request->getPost('status_bayar');
        $metodeBayar = (string) $this->request->getPost('metode_bayar');
        $jatuhTempo  = trim((string) $this->request->getPost('jatuh_tempo'));

        if (! in_array($statusBayar, ['lunas', 'tempo'], true)) {
            return redirect()->back()->withInput()->with('error', 'Status pembayaran tidak valid.');
        }

        if ($statusBayar === 'lunas' && ! in_array($metodeBayar, ['tunai', 'transfer'], true)) {
            return redirect()->back()->withInput()->with('error', 'Pilih metode bayar (Tunai atau Transfer) untuk pembelian lunas.');
        }

        if ($statusBayar === 'tempo') {
            if ($jatuhTempo === '') {
                return redirect()->back()->withInput()->with('error', 'Tanggal jatuh tempo wajib diisi untuk pembelian tempo.');
            }
            $jtDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $jatuhTempo);
            if (! $jtDate || $jtDate->format('Y-m-d') !== $jatuhTempo) {
                return redirect()->back()->withInput()->with('error', 'Format tanggal jatuh tempo tidak valid.');
            }
            if ($jatuhTempo < $dateOnly) {
                return redirect()->back()->withInput()->with('error', 'Tanggal jatuh tempo tidak boleh lebih awal dari tanggal stok masuk (' . tgl_indo($dateOnly) . ').');
            }
        }

        $productIds = (array) $this->request->getPost('product_id');
        $qtys       = (array) $this->request->getPost('qty');
        $hargaBelis = (array) $this->request->getPost('harga_beli');

        $items = [];
        foreach ($productIds as $i => $pid) {
            $pid   = (int) $pid;
            $qty   = (int) ($qtys[$i] ?? 0);
            $harga = (int) ($hargaBelis[$i] ?? -1);
            if ($pid <= 0) {
                continue;
            }
            if ($qty <= 0) {
                return redirect()->back()->withInput()->with('error', 'Jumlah barang masuk harus lebih dari 0.');
            }
            if ($harga < 0) {
                return redirect()->back()->withInput()->with('error', 'Harga beli tidak boleh negatif.');
            }
            $items[] = [
                'product_id' => $pid,
                'qty'        => $qty,
                'harga_beli' => $harga,
                'subtotal'   => $qty * $harga,
            ];
        }

        if (empty($items)) {
            return redirect()->back()->withInput()->with('error', 'Tambahkan minimal 1 baris produk.');
        }

        $total = 0;
        foreach ($items as $item) {
            $total += $item['subtotal'];
        }

        $db = db_connect();
        $db->transBegin();

        try {
            $header = [
                'supplier_id'   => $supplierId > 0 ? $supplierId : null,
                'user_id'       => (int) $this->session->get('user_id'),
                'tanggal'       => $tanggal,
                'total'         => $total,
                'status_bayar'  => $statusBayar,
                'metode_bayar'  => $statusBayar === 'lunas' ? $metodeBayar : null,
                'jatuh_tempo'   => $statusBayar === 'tempo' ? $jatuhTempo : null,
                'tanggal_lunas' => $statusBayar === 'lunas' ? $tanggal : null,
            ];

            $db->table('stock_ins')->insert($header);
            $stockInId = (int) $db->insertID();

            foreach ($items as $item) {
                $row = $db->query('SELECT id, stok, nama FROM products WHERE id = ? FOR UPDATE', [$item['product_id']])->getRowArray();
                if (! $row) {
                    throw new \RuntimeException('Produk tidak ditemukan.');
                }

                $db->table('stock_in_details')->insert([
                    'stock_in_id' => $stockInId,
                    'product_id'  => $item['product_id'],
                    'qty'         => $item['qty'],
                    'harga_beli'  => $item['harga_beli'],
                    'subtotal'    => $item['subtotal'],
                ]);

                $db->table('products')
                    ->where('id', $item['product_id'])
                    ->update([
                        'stok'       => (int) $row['stok'] + $item['qty'],
                        'harga_beli' => $item['harga_beli'],
                    ]);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan transaksi stok masuk.');
            }

            $db->transCommit();
            return redirect()->to('/stock-ins/detail/' . $stockInId)->with('success', 'Stok masuk berhasil disimpan. Stok dan harga beli produk telah diperbarui.');
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan stok masuk: ' . $e->getMessage());
        }
    }

    public function tempo()
    {
        $bills = $this->stockInModel
            ->select('stock_ins.*, suppliers.nama AS supplier_name, suppliers.telepon AS supplier_phone, users.nama AS user_name')
            ->join('suppliers', 'suppliers.id = stock_ins.supplier_id', 'left')
            ->join('users', 'users.id = stock_ins.user_id', 'left')
            ->where('stock_ins.status_bayar', 'tempo')
            ->orderBy('stock_ins.jatuh_tempo', 'ASC')
            ->findAll();

        $totalDebt = 0;
        foreach ($bills as $b) {
            $totalDebt += (int) $b['total'];
        }

        return view('stock_ins/tempo', [
            'title'      => 'Tagihan Tempo - Toko Felisya',
            'pageTitle'  => 'Daftar Tagihan Tempo ke Sales',
            'bills'      => $bills,
            'totalDebt'  => $totalDebt,
            'tempoAlert' => $this->stockInModel->countOverdueAndSoon(3),
            'isClosed'   => $this->closingModel->isDateClosed(date('Y-m-d')),
        ]);
    }

    public function detail(int $id)
    {
        $stockIn = $this->stockInModel
            ->select('stock_ins.*, suppliers.nama AS supplier_name, suppliers.telepon AS supplier_phone, users.nama AS user_name')
            ->join('suppliers', 'suppliers.id = stock_ins.supplier_id', 'left')
            ->join('users', 'users.id = stock_ins.user_id', 'left')
            ->where('stock_ins.id', $id)
            ->first();

        if (! $stockIn) {
            return redirect()->to('/stock-ins')->with('error', 'Data stok masuk tidak ditemukan.');
        }

        return view('stock_ins/detail', [
            'title'     => 'Detail Stok Masuk #' . $id,
            'pageTitle' => 'Detail Stok Masuk #' . $id,
            'stockIn'   => $stockIn,
            'details'   => $this->detailModel->getByStockInId($id),
            'isClosed'  => $this->closingModel->isDateClosed(date('Y-m-d')),
        ]);
    }

    public function settle(int $id)
    {
        $stockIn = $this->stockInModel->find($id);
        if (! $stockIn) {
            return redirect()->to('/stock-ins/tempo')->with('error', 'Tagihan tidak ditemukan.');
        }

        if ($stockIn['status_bayar'] !== 'tempo') {
            return redirect()->back()->with('error', 'Tagihan ini sudah berstatus lunas.');
        }

        $metodeBayar = (string) $this->request->getPost('metode_bayar');
        if (! in_array($metodeBayar, ['tunai', 'transfer'], true)) {
            return redirect()->back()->with('error', 'Pilih metode pelunasan (Tunai atau Transfer).');
        }

        $tglInput = trim((string) $this->request->getPost('tanggal_lunas'));
        $dateOnly = $tglInput !== '' ? date('Y-m-d', strtotime($tglInput)) : date('Y-m-d');

        if ($this->closingModel->isDateClosed($dateOnly)) {
            return redirect()->back()->with('error', 'Kas tanggal ' . tgl_indo($dateOnly) . ' sudah ditutup. Pelunasan tidak dapat dicatat pada tanggal tersebut.');
        }

        $this->stockInModel->skipValidation(true)->update($id, [
            'status_bayar'  => 'lunas',
            'metode_bayar'  => $metodeBayar,
            'tanggal_lunas' => $dateOnly . ' ' . date('H:i:s'),
        ]);

        $msg = 'Tagihan #' . $id . ' berhasil dilunasi melalui ' . label_metode_bayar($metodeBayar) . '.';
        if ($metodeBayar === 'tunai') {
            $msg .= ' Pembayaran akan mengurangi perhitungan kas tanggal ' . tgl_indo($dateOnly) . '.';
        }

        return redirect()->to('/stock-ins/detail/' . $id)->with('success', $msg);
    }
}
