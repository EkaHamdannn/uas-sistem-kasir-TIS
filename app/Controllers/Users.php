<?php

namespace App\Controllers;

use App\Models\UserModel;

class Users extends BaseController
{
    private UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function index()
    {
        $keyword = trim((string) $this->request->getGet('q'));
        $builder = $this->userModel->orderBy('role', 'ASC')->orderBy('nama', 'ASC');

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('nama', $keyword)
                ->orLike('username', $keyword)
                ->groupEnd();
        }

        return view('users/index', [
            'title'     => 'Data Pengguna - Toko Felisya',
            'pageTitle' => 'Manajemen Pengguna',
            'users'     => $builder->paginate(12),
            'pager'     => $this->userModel->pager,
            'keyword'   => $keyword,
        ]);
    }

    public function store()
    {
        $password = (string) $this->request->getPost('password');
        if (strlen($password) < 6) {
            return redirect()->back()->withInput()->with('error', 'Password minimal 6 karakter.');
        }

        $data = [
            'nama'          => trim((string) $this->request->getPost('nama')),
            'username'      => trim((string) $this->request->getPost('username')),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role'          => (string) $this->request->getPost('role'),
            'is_active'     => 1,
        ];

        if (! $this->userModel->insert($data)) {
            return redirect()->back()->withInput()->with('errors', $this->userModel->errors());
        }

        return redirect()->to('/users')->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $user = $this->userModel->find($id);
        if (! $user) {
            return redirect()->to('/users')->with('error', 'Pengguna tidak ditemukan.');
        }

        $password = (string) $this->request->getPost('password');
        $data     = [
            'id'       => $id,
            'nama'     => trim((string) $this->request->getPost('nama')),
            'username' => trim((string) $this->request->getPost('username')),
            'role'     => (string) $this->request->getPost('role'),
        ];

        if ($password !== '') {
            if (strlen($password) < 6) {
                return redirect()->back()->withInput()->with('error', 'Password baru minimal 6 karakter.');
            }
            $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        if (! $this->userModel->update($id, $data)) {
            return redirect()->back()->withInput()->with('errors', $this->userModel->errors());
        }

        return redirect()->to('/users')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggle(int $id)
    {
        $user = $this->userModel->find($id);
        if (! $user) {
            return redirect()->to('/users')->with('error', 'Pengguna tidak ditemukan.');
        }

        if ($id === (int) $this->session->get('user_id')) {
            return redirect()->to('/users')->with('error', 'Anda tidak dapat menonaktifkan akun yang sedang dipakai.');
        }

        $newStatus = (int) $user['is_active'] === 1 ? 0 : 1;
        $this->userModel->skipValidation(true)->update($id, ['is_active' => $newStatus]);

        return redirect()->to('/users')->with('success', $newStatus === 1 ? 'Akun berhasil diaktifkan.' : 'Akun berhasil dinonaktifkan.');
    }
}
