<?php

namespace App\Controllers;

use App\Models\CashClosingModel;
use App\Models\ProductModel;
use App\Models\SaleDetailModel;
use App\Models\SaleModel;

class Sales extends BaseController
{
    private SaleModel $saleModel;
    private SaleDetailModel $saleDetailModel;
    private ProductModel $productModel;
    private CashClosingModel $closingModel;

    public function __construct()
    {
        $this->saleModel       = new SaleModel();
        $this->saleDetailModel = new SaleDetailModel();
        $this->productModel    = new ProductModel();
        $this->closingModel    = new CashClosingModel();
    }

    public function pos()
    {
        $products = $this->productModel
            ->where('is_active', 1)
            ->orderBy('nama', 'ASC')
            ->findAll(200);

        return view('sales/pos', [
            'title'     => 'Transaksi Kasir - Toko Felisya',
            'pageTitle' => 'Transaksi Penjualan (Kasir)',
            'products'  => $products,
            'isClosed'  => $this->closingModel->isDateClosed(date('Y-m-d')),
        ]);
    }

    public function searchProducts()
    {
        $barcode = trim((string) $this->request->getGet('barcode'));
        $q       = trim((string) $this->request->getGet('q'));

        $builder = $this->productModel
            ->select('id, kode, barcode, barcode_grosir, nama, satuan, harga_jual, satuan_grosir, isi_grosir, harga_grosir, stok')
            ->where('is_active', 1);

        if ($barcode !== '') {
            // 1. Cek kecocokan persis dengan barcode eceran
            $product = (clone $builder)->where('barcode', $barcode)->first();
            if ($product) {
                return $this->response->setJSON([
                    'success'    => true,
                    'exact'      => true,
                    'match_type' => 'eceran',
                    'data'       => [$product],
                ]);
            }

            // 2. Cek kecocokan persis dengan barcode grosir (pak/renceng/dus)
            $productGrosir = (clone $builder)
                ->where('barcode_grosir', $barcode)
                ->where('satuan_grosir IS NOT NULL', null, false)
                ->where('isi_grosir >', 0)
                ->where('harga_grosir >', 0)
                ->first();
            if ($productGrosir) {
                return $this->response->setJSON([
                    'success'    => true,
                    'exact'      => true,
                    'match_type' => 'grosir',
                    'data'       => [$productGrosir],
                ]);
            }

            return $this->response->setJSON([
                'success'    => true,
                'exact'      => true,
                'match_type' => null,
                'data'       => [],
            ]);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('nama', $q)
                ->orLike('kode', $q)
                ->orLike('barcode', $q)
                ->orLike('barcode_grosir', $q)
                ->groupEnd();
        }

        $results = $builder->orderBy('nama', 'ASC')->findAll(25);
        return $this->response->setJSON(['success' => true, 'exact' => false, 'match_type' => 'eceran', 'data' => $results]);
    }

    public function store()
    {
        $today = date('Y-m-d');
        if ($this->closingModel->isDateClosed($today)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Kas tanggal ' . tgl_indo($today) . ' sudah ditutup. Transaksi baru tidak dapat disimpan.',
            ]);
        }

        $payload = $this->request->getJSON(true);
        if (! is_array($payload)) {
            $payload = [
                'items'        => json_decode((string) $this->request->getPost('items'), true) ?: [],
                'metode_bayar' => (string) $this->request->getPost('metode_bayar'),
                'bayar'        => $this->request->getPost('bayar'),
            ];
        }

        $items       = $payload['items'] ?? [];
        $metodeBayar = (string) ($payload['metode_bayar'] ?? 'tunai');
        $bayarRaw    = $payload['bayar'] ?? '';

        if (! in_array($metodeBayar, ['tunai', 'transfer', 'ewallet'], true)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Metode pembayaran tidak valid.',
            ]);
        }

        if (! is_array($items) || empty($items)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Keranjang belanja masih kosong.',
            ]);
        }

        if ($bayarRaw === '' || ! is_numeric($bayarRaw) || (int) $bayarRaw < 0) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Nominal bayar tidak valid.',
            ]);
        }
        $bayar = (int) $bayarRaw;

        $db = db_connect();
        $db->transBegin();

        try {
            $now             = date('Y-m-d H:i:s');
            $total           = 0;
            $preparedDetails = [];
            $stockNeededMap  = [];
            $lockedProducts  = [];

            // Urutkan product_id agar penguncian baris konsisten (hindari deadlock)
            $productIds = [];
            foreach ($items as $it) {
                $pid = (int) ($it['product_id'] ?? 0);
                if ($pid > 0) {
                    $productIds[$pid] = $pid;
                }
            }
            sort($productIds);

            if (empty($productIds)) {
                throw new \RuntimeException('Produk di keranjang tidak valid.');
            }

            // Kunci semua baris produk yang terlibat dalam transaksi
            foreach ($productIds as $pid) {
                $row = $db->query('SELECT * FROM products WHERE id = ? FOR UPDATE', [$pid])->getRowArray();
                if (! $row || (int) $row['is_active'] !== 1) {
                    throw new \RuntimeException('Ada produk yang tidak ditemukan atau sudah dinonaktifkan.');
                }
                $lockedProducts[$pid] = $row;
            }

            // Hitung ulang harga, satuan, isi, dan subtotal di server
            foreach ($items as $it) {
                $pid        = (int) ($it['product_id'] ?? 0);
                $qty        = (int) ($it['qty'] ?? 0);
                $tipeSatuan = (string) ($it['tipe_satuan'] ?? 'eceran');

                if (! isset($lockedProducts[$pid])) {
                    throw new \RuntimeException('Produk tidak valid.');
                }
                if ($qty <= 0) {
                    throw new \RuntimeException('Jumlah beli harus lebih dari 0.');
                }

                $product = $lockedProducts[$pid];

                if ($tipeSatuan === 'grosir') {
                    if (empty($product['satuan_grosir']) || empty($product['isi_grosir']) || empty($product['harga_grosir'])) {
                        throw new \RuntimeException('Produk "' . $product['nama'] . '" tidak memiliki harga grosir.');
                    }
                    $satuan      = (string) $product['satuan_grosir'];
                    $isi         = (int) $product['isi_grosir'];
                    $hargaSatuan = (int) $product['harga_grosir'];
                } else {
                    $satuan      = (string) $product['satuan'];
                    $isi         = 1;
                    $hargaSatuan = (int) $product['harga_jual'];
                }

                $subtotal = $qty * $hargaSatuan;
                $total   += $subtotal;

                $retailNeeded = $qty * $isi;
                $stockNeededMap[$pid] = ($stockNeededMap[$pid] ?? 0) + $retailNeeded;

                $preparedDetails[] = [
                    'product_id'        => $pid,
                    'satuan'            => $satuan,
                    'isi'               => $isi,
                    'qty'               => $qty,
                    'harga_satuan'      => $hargaSatuan,
                    'harga_beli_satuan' => (int) $product['harga_beli'],
                    'subtotal'          => $subtotal,
                ];
            }

            // Validasi stok tidak boleh negatif
            foreach ($stockNeededMap as $pid => $needed) {
                $currentStock = (int) $lockedProducts[$pid]['stok'];
                if ($needed > $currentStock) {
                    throw new \RuntimeException(
                        'Stok "' . $lockedProducts[$pid]['nama'] . '" tidak cukup. Tersedia: ' . $currentStock . ' ' . $lockedProducts[$pid]['satuan'] . ', dibutuhkan: ' . $needed . ' ' . $lockedProducts[$pid]['satuan'] . '.'
                    );
                }
            }

            // Validasi uang bayar
            if ($bayar < $total) {
                throw new \RuntimeException(
                    'Nominal bayar kurang. Total belanja ' . rupiah($total) . ', dibayar ' . rupiah($bayar) . '.'
                );
            }

            $kembalian = $bayar - $total;

            // Buat nomor faktur unik dengan aman
            $noFaktur = $this->saleModel->generateInvoiceNumber($today);
            $saleData = [
                'user_id'      => (int) $this->session->get('user_id'),
                'no_faktur'    => $noFaktur,
                'tanggal'      => $now,
                'total'        => $total,
                'metode_bayar' => $metodeBayar,
                'bayar'        => $bayar,
                'kembalian'    => $kembalian,
                'status'       => 'selesai',
            ];

            $db->table('sales')->insert($saleData);
            $saleId = (int) $db->insertID();

            foreach ($preparedDetails as $detail) {
                $detail['sale_id'] = $saleId;
                $db->table('sale_details')->insert($detail);
            }

            // Kurangi stok
            foreach ($stockNeededMap as $pid => $needed) {
                $newStock = (int) $lockedProducts[$pid]['stok'] - $needed;
                $db->table('products')->where('id', $pid)->update(['stok' => $newStock]);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Terjadi kesalahan saat menyimpan transaksi.');
            }

            $db->transCommit();

            return $this->response->setJSON([
                'success'     => true,
                'message'     => 'Transaksi berhasil disimpan.',
                'sale_id'     => $saleId,
                'no_faktur'   => $noFaktur,
                'total'       => $total,
                'bayar'       => $bayar,
                'kembalian'   => $kembalian,
                'receipt_url' => site_url('sales/receipt/' . $saleId),
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function index()
    {
        $keyword = trim((string) $this->request->getGet('q'));
        $start   = trim((string) $this->request->getGet('start'));
        $end     = trim((string) $this->request->getGet('end'));
        $status  = (string) $this->request->getGet('status');
        $metode  = (string) $this->request->getGet('metode');

        $builder = $this->saleModel
            ->select('sales.*, users.nama AS cashier_name')
            ->join('users', 'users.id = sales.user_id', 'left')
            ->orderBy('sales.tanggal', 'DESC')
            ->orderBy('sales.id', 'DESC');

        if ($keyword !== '') {
            $builder->like('sales.no_faktur', $keyword);
        }
        if ($start !== '') {
            $builder->where('DATE(sales.tanggal) >=', $start);
        }
        if ($end !== '') {
            $builder->where('DATE(sales.tanggal) <=', $end);
        }
        if (in_array($status, ['selesai', 'batal'], true)) {
            $builder->where('sales.status', $status);
        }
        if (in_array($metode, ['tunai', 'transfer', 'ewallet'], true)) {
            $builder->where('sales.metode_bayar', $metode);
        }

        return view('sales/index', [
            'title'     => 'Riwayat Transaksi - Toko Felisya',
            'pageTitle' => 'Riwayat Transaksi Penjualan',
            'sales'     => $builder->paginate(15),
            'pager'     => $this->saleModel->pager,
            'keyword'   => $keyword,
            'start'     => $start,
            'end'       => $end,
            'status'    => $status,
            'metode'    => $metode,
        ]);
    }

    public function detail(int $id)
    {
        $sale = $this->saleModel
            ->select('sales.*, users.nama AS cashier_name')
            ->join('users', 'users.id = sales.user_id', 'left')
            ->where('sales.id', $id)
            ->first();

        if (! $sale) {
            return redirect()->to('/sales')->with('error', 'Transaksi tidak ditemukan.');
        }

        $saleDate = date('Y-m-d', strtotime($sale['tanggal']));

        return view('sales/detail', [
            'title'     => 'Detail Transaksi ' . $sale['no_faktur'],
            'pageTitle' => 'Detail Transaksi ' . $sale['no_faktur'],
            'sale'      => $sale,
            'details'   => $this->saleDetailModel->getBySaleId($id),
            'isClosed'  => $this->closingModel->isDateClosed($saleDate),
        ]);
    }

    public function receipt(int $id)
    {
        $sale = $this->saleModel
            ->select('sales.*, users.nama AS cashier_name')
            ->join('users', 'users.id = sales.user_id', 'left')
            ->where('sales.id', $id)
            ->first();

        if (! $sale) {
            return redirect()->to('/sales')->with('error', 'Transaksi tidak ditemukan.');
        }

        return view('sales/receipt', [
            'sale'    => $sale,
            'details' => $this->saleDetailModel->getBySaleId($id),
        ]);
    }

    public function cancel(int $id)
    {
        $db = db_connect();
        $db->transBegin();

        try {
            $sale = $db->query('SELECT * FROM sales WHERE id = ? FOR UPDATE', [$id])->getRowArray();
            if (! $sale) {
                throw new \RuntimeException('Transaksi tidak ditemukan.');
            }

            if ($sale['status'] === 'batal') {
                throw new \RuntimeException('Transaksi sudah dibatalkan sebelumnya.');
            }

            $saleDate = date('Y-m-d', strtotime($sale['tanggal']));
            if ($this->closingModel->isDateClosed($saleDate)) {
                throw new \RuntimeException('Kas tanggal ' . tgl_indo($saleDate) . ' sudah ditutup. Transaksi tidak dapat dibatalkan.');
            }

            $details = $db->table('sale_details')->where('sale_id', $id)->get()->getResultArray();

            foreach ($details as $d) {
                $pid = (int) $d['product_id'];
                $product = $db->query('SELECT id, stok FROM products WHERE id = ? FOR UPDATE', [$pid])->getRowArray();
                if ($product) {
                    $returnQty = (int) $d['qty'] * (int) $d['isi'];
                    $db->table('products')->where('id', $pid)->update([
                        'stok' => (int) $product['stok'] + $returnQty,
                    ]);
                }
            }

            $db->table('sales')->where('id', $id)->update(['status' => 'batal']);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal membatalkan transaksi.');
            }

            $db->transCommit();
            return redirect()->to('/sales/detail/' . $id)->with('success', 'Transaksi ' . $sale['no_faktur'] . ' berhasil dibatalkan dan stok produk telah dikembalikan.');
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
