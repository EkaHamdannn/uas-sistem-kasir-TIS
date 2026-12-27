<?php

namespace App\Models;

use CodeIgniter\Model;

class CategoryModel extends Model
{
    protected $table         = 'categories';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['nama'];

    protected $validationRules = [
        'id'   => 'permit_empty|is_natural_no_zero',
        'nama' => 'required|min_length[2]|max_length[100]|is_unique[categories.nama,id,{id}]',
    ];

    protected $validationMessages = [
        'nama' => [
            'required'  => 'Nama kategori wajib diisi.',
            'is_unique' => 'Nama kategori sudah ada.',
        ],
    ];
}
