<?php

namespace App\Controllers;

use App\Models\ProductModel;
use App\Models\StockInModel;

class Dashboard extends BaseController
{
    public function index()
    {
        $db    = db_connect();
        $today = date('Y-m-d');

        // Penjualan & jumlah transaksi hari ini (status selesai)
        $todayStats = $db->table('sales')
            ->select('COUNT(id) AS trx_count, COALESCE(SUM(total), 0) AS total_sales')
            ->where('DATE(tanggal)', $today)
            ->where('status', 'selesai')
            ->get()
            ->getRowArray();

        // Laba kotor hari ini
        $todayProfitRow = $db->table('sale_details')
            ->select('COALESCE(SUM(sale_details.subtotal - (sale_details.harga_beli_satuan * sale_details.qty * sale_details.isi)), 0) AS gross_profit', false)
            ->join('sales', 'sales.id = sale_details.sale_id')
            ->where('DATE(sales.tanggal)', $today)
            ->where('sales.status', 'selesai')
            ->get()
            ->getRowArray();

        // Grafik penjualan 7 hari terakhir
        $chartLabels = [];
        $chartData   = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $row = $db->table('sales')
                ->select('COALESCE(SUM(total), 0) AS omzet')
                ->where('DATE(tanggal)', $d)
                ->where('status', 'selesai')
                ->get()
                ->getRowArray();
            $chartLabels[] = date('d/m', strtotime($d));
            $chartData[]   = (int) ($row['omzet'] ?? 0);
        }

        // Produk stok menipis
        $productModel = new ProductModel();
        $lowStock     = $productModel->getLowStockProducts(15);

        // Tagihan tempo
        $stockInModel = new StockInModel();
        $tempoAlert   = $stockInModel->countOverdueAndSoon(3);

        $upcomingBills = $db->table('stock_ins')
            ->select('stock_ins.*, suppliers.nama AS supplier_name')
            ->join('suppliers', 'suppliers.id = stock_ins.supplier_id', 'left')
            ->where('stock_ins.status_bayar', 'tempo')
            ->orderBy('stock_ins.jatuh_tempo', 'ASC')
            ->limit(5)
            ->get()
            ->getResultArray();

        return view('dashboard/index', [
            'title'         => 'Dashboard - Toko Felisya',
            'pageTitle'     => 'Dashboard Pemilik',
            'todaySales'    => (int) ($todayStats['total_sales'] ?? 0),
            'todayTrx'      => (int) ($todayStats['trx_count'] ?? 0),
            'todayProfit'   => (int) ($todayProfitRow['gross_profit'] ?? 0),
            'lowStock'      => $lowStock,
            'tempoAlert'    => $tempoAlert,
            'upcomingBills' => $upcomingBills,
            'chartLabels'   => $chartLabels,
            'chartData'     => $chartData,
        ]);
    }
}
