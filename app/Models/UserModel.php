<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $allowedFields    = ['nama', 'username', 'password_hash', 'role', 'is_active'];

    protected $validationRules = [
        'id'       => 'permit_empty|is_natural_no_zero',
        'nama'     => 'required|min_length[2]|max_length[100]',
        'username' => 'required|alpha_dash|min_length[3]|max_length[50]|is_unique[users.username,id,{id}]',
        'role'     => 'required|in_list[pemilik,kasir]',
    ];

    protected $validationMessages = [
        'nama' => [
            'required' => 'Nama wajib diisi.',
        ],
        'username' => [
            'required'   => 'Username wajib diisi.',
            'alpha_dash' => 'Username hanya boleh berisi huruf, angka, garis bawah, atau strip.',
            'is_unique'  => 'Username sudah digunakan.',
        ],
        'role' => [
            'in_list' => 'Peran tidak valid.',
        ],
    ];
}
