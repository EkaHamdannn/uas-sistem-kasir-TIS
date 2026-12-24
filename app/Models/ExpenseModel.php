<?php

namespace App\Models;

use CodeIgniter\Model;

class ExpenseModel extends Model
{
    protected $table         = 'expenses';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['user_id', 'tanggal', 'kategori', 'keterangan', 'jumlah'];

    protected $validationRules = [
        'user_id'    => 'required|is_natural_no_zero',
        'tanggal'    => 'required',
        'kategori'   => 'required|max_length[50]',
        'keterangan' => 'required|max_length[255]',
        'jumlah'     => 'required|is_natural_no_zero',
    ];

    protected $validationMessages = [
        'kategori' => [
            'required' => 'Kategori pengeluaran wajib diisi.',
        ],
        'keterangan' => [
            'required' => 'Keterangan pengeluaran wajib diisi.',
        ],
        'jumlah' => [
            'required'           => 'Jumlah pengeluaran wajib diisi.',
            'is_natural_no_zero' => 'Jumlah pengeluaran harus lebih dari 0.',
        ],
    ];
}
