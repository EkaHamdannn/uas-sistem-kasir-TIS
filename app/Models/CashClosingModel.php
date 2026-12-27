<?php

namespace App\Models;

use CodeIgniter\Model;

class CashClosingModel extends Model
{
    protected $table         = 'cash_closings';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'user_id',
        'tanggal',
        'modal_awal',
        'kas_seharusnya',
        'uang_fisik',
        'selisih',
        'disetor',
        'catatan',
    ];

    protected $validationRules = [
        'id'         => 'permit_empty|is_natural_no_zero',
        'user_id'    => 'required|is_natural_no_zero',
        'tanggal'    => 'required|valid_date[Y-m-d]|is_unique[cash_closings.tanggal,id,{id}]',
        'modal_awal' => 'required|is_natural',
        'uang_fisik' => 'required|is_natural',
        'disetor'    => 'required|is_natural',
        'catatan'    => 'permit_empty|max_length[255]',
    ];

    public function isDateClosed(string $date): bool
    {
        $normalized = date('Y-m-d', strtotime($date));
        return $this->where('tanggal', $normalized)->countAllResults() > 0;
    }

    public function getSummaryForDate(string $date): array
    {
        $db         = $this->db;
        $normalized = date('Y-m-d', strtotime($date));

        // Penjualan tunai berstatus selesai
        $cashSales = (int) ($db->table('sales')
            ->selectSum('total')
            ->where('DATE(tanggal)', $normalized)
            ->where('metode_bayar', 'tunai')
            ->where('status', 'selesai')
            ->get()
            ->getRowArray()['total'] ?? 0);

        // Penjualan non-tunai (transfer & ewallet) sebagai informasi
        $transferSales = (int) ($db->table('sales')
            ->selectSum('total')
            ->where('DATE(tanggal)', $normalized)
            ->where('metode_bayar', 'transfer')
            ->where('status', 'selesai')
            ->get()
            ->getRowArray()['total'] ?? 0);

        $ewalletSales = (int) ($db->table('sales')
            ->selectSum('total')
            ->where('DATE(tanggal)', $normalized)
            ->where('metode_bayar', 'ewallet')
            ->where('status', 'selesai')
            ->get()
            ->getRowArray()['total'] ?? 0);

        // Pembayaran tunai ke sales berdasarkan tanggal_lunas
        $cashSalesPayments = (int) ($db->table('stock_ins')
            ->selectSum('total')
            ->where('DATE(tanggal_lunas)', $normalized)
            ->where('status_bayar', 'lunas')
            ->where('metode_bayar', 'tunai')
            ->get()
            ->getRowArray()['total'] ?? 0);

        // Pengeluaran operasional
        $expenses = (int) ($db->table('expenses')
            ->selectSum('jumlah')
            ->where('DATE(tanggal)', $normalized)
            ->get()
            ->getRowArray()['jumlah'] ?? 0);

        // Jumlah transaksi selesai
        $trxCount = (int) $db->table('sales')
            ->where('DATE(tanggal)', $normalized)
            ->where('status', 'selesai')
            ->countAllResults();

        return [
            'tanggal'             => $normalized,
            'trx_count'           => $trxCount,
            'penjualan_tunai'     => $cashSales,
            'penjualan_transfer'  => $transferSales,
            'penjualan_ewallet'   => $ewalletSales,
            'penjualan_non_tunai' => $transferSales + $ewalletSales,
            'bayar_sales_tunai'   => $cashSalesPayments,
            'pengeluaran'         => $expenses,
            'keluar_dari_kas'     => $cashSalesPayments + $expenses,
        ];
    }
}
