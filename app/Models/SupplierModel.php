<?php

namespace App\Models;

use CodeIgniter\Model;

class SupplierModel extends Model
{
    protected $table         = 'suppliers';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['nama', 'telepon'];

    protected $validationRules = [
        'nama'    => 'required|min_length[2]|max_length[100]',
        'telepon' => 'permit_empty|max_length[20]',
    ];

    protected $validationMessages = [
        'nama' => [
            'required' => 'Nama pemasok wajib diisi.',
        ],
    ];
}
