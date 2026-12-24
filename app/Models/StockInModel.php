<?php

namespace App\Models;

use CodeIgniter\Model;

class StockInModel extends Model
{
    protected $table         = 'stock_ins';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'supplier_id',
        'user_id',
        'tanggal',
        'total',
        'status_bayar',
        'metode_bayar',
        'jatuh_tempo',
        'tanggal_lunas',
    ];

    protected $validationRules = [
        'user_id'      => 'required|is_natural_no_zero',
        'tanggal'      => 'required',
        'total'        => 'required|is_natural',
        'status_bayar' => 'required|in_list[lunas,tempo]',
        'metode_bayar' => 'permit_empty|in_list[tunai,transfer]',
        'jatuh_tempo'  => 'permit_empty|valid_date[Y-m-d]',
    ];

    public function countOverdueAndSoon(int $daysAhead = 3): array
    {
        $today = date('Y-m-d');
        $soon  = date('Y-m-d', strtotime("+{$daysAhead} days"));

        $overdue = $this->where('status_bayar', 'tempo')
            ->where('jatuh_tempo <', $today)
            ->countAllResults();

        $dueSoon = $this->where('status_bayar', 'tempo')
            ->where('jatuh_tempo >=', $today)
            ->where('jatuh_tempo <=', $soon)
            ->countAllResults();

        $totalUnpaid = $this->where('status_bayar', 'tempo')->countAllResults();

        return [
            'overdue'      => $overdue,
            'due_soon'     => $dueSoon,
            'total_unpaid' => $totalUnpaid,
        ];
    }
}
