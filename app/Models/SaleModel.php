<?php

namespace App\Models;

use CodeIgniter\Model;

class SaleModel extends Model
{
    protected $table         = 'sales';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'user_id',
        'no_faktur',
        'tanggal',
        'total',
        'metode_bayar',
        'bayar',
        'kembalian',
        'status',
    ];

    protected $validationRules = [
        'id'           => 'permit_empty|is_natural_no_zero',
        'user_id'      => 'required|is_natural_no_zero',
        'no_faktur'    => 'required|max_length[30]|is_unique[sales.no_faktur,id,{id}]',
        'tanggal'      => 'required',
        'total'        => 'required|is_natural',
        'metode_bayar' => 'required|in_list[tunai,transfer,ewallet]',
        'bayar'        => 'required|is_natural',
        'kembalian'    => 'required|is_natural',
        'status'       => 'required|in_list[selesai,batal]',
    ];

    public function generateInvoiceNumber(string $date = ''): string
    {
        $datePart = $date !== '' ? date('Ymd', strtotime($date)) : date('Ymd');
        $prefix   = 'TRX-' . $datePart . '-';

        $last = $this->select('no_faktur')
            ->like('no_faktur', $prefix, 'after')
            ->orderBy('id', 'DESC')
            ->first();

        $next = 1;
        if ($last && isset($last['no_faktur'])) {
            $suffix = substr($last['no_faktur'], strlen($prefix));
            $next   = (int) $suffix + 1;
        }

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
