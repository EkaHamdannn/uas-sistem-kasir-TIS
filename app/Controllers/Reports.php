<?php

namespace App\Controllers;

class Reports extends BaseController
{
    public function index()
    {
        $db   = db_connect();
        $mode = (string) $this->request->getGet('mode');
        if (! in_array($mode, ['harian', 'bulanan'], true)) {
            $mode = 'harian';
        }

        $start = trim((string) $this->request->getGet('start'));
        $end   = trim((string) $this->request->getGet('end'));
        $month = trim((string) $this->request->getGet('month'));

        if ($mode === 'bulanan') {
            if ($month === '' || ! preg_match('/^\d{4}-\d{2}$/', $month)) {
                $month = date('Y-m');
            }
            $start = $month . '-01';
            $end   = date('Y-m-t', strtotime($start));
        } else {
            if ($start === '' || ! strtotime($start)) {
                $start = date('Y-m-01');
            } else {
                $start = date('Y-m-d', strtotime($start));
            }
            if ($end === '' || ! strtotime($end)) {
                $end = date('Y-m-d');
            } else {
                $end = date('Y-m-d', strtotime($end));
            }
            $month = substr($start, 0, 7);
        }

        // 1. Omzet harian dalam rentang
        $omzetRows = $db->query("
            SELECT
                DATE(tanggal) AS tgl,
                COUNT(id) AS jumlah_trx,
                COALESCE(SUM(CASE WHEN metode_bayar = 'tunai' THEN total ELSE 0 END), 0) AS tunai,
                COALESCE(SUM(CASE WHEN metode_bayar = 'transfer' THEN total ELSE 0 END), 0) AS transfer,
                COALESCE(SUM(CASE WHEN metode_bayar = 'ewallet' THEN total ELSE 0 END), 0) AS ewallet,
                COALESCE(SUM(total), 0) AS omzet
            FROM sales
            WHERE status = 'selesai'
              AND DATE(tanggal) BETWEEN ? AND ?
            GROUP BY DATE(tanggal)
            ORDER BY tgl ASC
        ", [$start, $end])->getResultArray();

        $totalOmzet    = 0;
        $totalTrx      = 0;
        $totalTunai    = 0;
        $totalTransfer = 0;
        $totalEwallet  = 0;
        foreach ($omzetRows as $r) {
            $totalOmzet    += (int) $r['omzet'];
            $totalTrx      += (int) $r['jumlah_trx'];
            $totalTunai    += (int) $r['tunai'];
            $totalTransfer += (int) $r['transfer'];
            $totalEwallet  += (int) $r['ewallet'];
        }

        // 2. Total Laba Kotor (harga jual - harga beli eceran * qty * isi)
        $profitRow = $db->query("
            SELECT COALESCE(SUM(sd.subtotal - (sd.harga_beli_satuan * sd.qty * sd.isi)), 0) AS laba_kotor
            FROM sale_details sd
            INNER JOIN sales s ON s.id = sd.sale_id
            WHERE s.status = 'selesai'
              AND DATE(s.tanggal) BETWEEN ? AND ?
        ", [$start, $end])->getRowArray();
        $totalLabaKotor = (int) ($profitRow['laba_kotor'] ?? 0);

        // 3. Pembayaran ke Sales (berdasarkan tanggal_lunas)
        $supplierPayments = $db->query("
            SELECT
                si.id,
                si.tanggal_lunas,
                si.metode_bayar,
                si.total,
                COALESCE(sup.nama, 'Tanpa pemasok') AS supplier_name,
                u.nama AS user_name
            FROM stock_ins si
            LEFT JOIN suppliers sup ON sup.id = si.supplier_id
            LEFT JOIN users u ON u.id = si.user_id
            WHERE si.status_bayar = 'lunas'
              AND DATE(si.tanggal_lunas) BETWEEN ? AND ?
            ORDER BY si.tanggal_lunas ASC
        ", [$start, $end])->getResultArray();

        $totalBayarSales      = 0;
        $totalBayarSalesTunai = 0;
        foreach ($supplierPayments as $sp) {
            $totalBayarSales += (int) $sp['total'];
            if ($sp['metode_bayar'] === 'tunai') {
                $totalBayarSalesTunai += (int) $sp['total'];
            }
        }

        // 4. Pengeluaran operasional
        $expenseRow = $db->query("
            SELECT COALESCE(SUM(jumlah), 0) AS total_pengeluaran
            FROM expenses
            WHERE DATE(tanggal) BETWEEN ? AND ?
        ", [$start, $end])->getRowArray();
        $totalPengeluaran = (int) ($expenseRow['total_pengeluaran'] ?? 0);

        // 5. Produk terlaris
        $topProducts = $db->query("
            SELECT
                p.kode,
                p.nama,
                p.satuan,
                COALESCE(SUM(sd.qty * sd.isi), 0) AS total_eceran,
                COALESCE(SUM(sd.subtotal), 0) AS total_omzet,
                COALESCE(SUM(sd.subtotal - (sd.harga_beli_satuan * sd.qty * sd.isi)), 0) AS laba_kotor
            FROM sale_details sd
            INNER JOIN sales s ON s.id = sd.sale_id
            INNER JOIN products p ON p.id = sd.product_id
            WHERE s.status = 'selesai'
              AND DATE(s.tanggal) BETWEEN ? AND ?
            GROUP BY p.id, p.kode, p.nama, p.satuan
            ORDER BY total_eceran DESC
            LIMIT 20
        ", [$start, $end])->getResultArray();

        // 6. Rekap kas
        $cashClosings = $db->query("
            SELECT cc.*, u.nama AS user_name
            FROM cash_closings cc
            LEFT JOIN users u ON u.id = cc.user_id
            WHERE cc.tanggal BETWEEN ? AND ?
            ORDER BY cc.tanggal ASC
        ", [$start, $end])->getResultArray();

        return view('reports/index', [
            'title'                => 'Laporan Penjualan - Toko Felisya',
            'pageTitle'            => 'Laporan & Rekap Keuangan',
            'mode'                 => $mode,
            'start'                => $start,
            'end'                  => $end,
            'month'                => $month,
            'omzetRows'            => $omzetRows,
            'totalOmzet'           => $totalOmzet,
            'totalTrx'             => $totalTrx,
            'totalTunai'           => $totalTunai,
            'totalTransfer'        => $totalTransfer,
            'totalEwallet'         => $totalEwallet,
            'totalLabaKotor'       => $totalLabaKotor,
            'supplierPayments'     => $supplierPayments,
            'totalBayarSales'      => $totalBayarSales,
            'totalBayarSalesTunai' => $totalBayarSalesTunai,
            'totalPengeluaran'     => $totalPengeluaran,
            'topProducts'          => $topProducts,
            'cashClosings'         => $cashClosings,
        ]);
    }
}
