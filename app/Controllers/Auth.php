<?php

namespace App\Controllers;

use App\Models\UserModel;

class Auth extends BaseController
{
    public function login()
    {
        if ($this->session->get('logged_in')) {
            return $this->redirectByRole((string) $this->session->get('role'));
        }

        return view('auth/login', ['title' => 'Login - Toko Felisya']);
    }

    public function attempt()
    {
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        if ($username === '' || $password === '') {
            return redirect()->back()->withInput()->with('error', 'Username dan password wajib diisi.');
        }

        $userModel = new UserModel();
        $user      = $userModel->where('username', $username)->first();

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            return redirect()->back()->withInput()->with('error', 'Username atau password salah.');
        }

        if ((int) $user['is_active'] !== 1) {
            return redirect()->back()->withInput()->with('error', 'Akun Anda sedang dinonaktifkan. Hubungi pemilik toko.');
        }

        $this->session->regenerate();
        $this->session->set([
            'logged_in' => true,
            'user_id'   => (int) $user['id'],
            'nama'      => $user['nama'],
            'username'  => $user['username'],
            'role'      => $user['role'],
        ]);

        return $this->redirectByRole($user['role'])->with('success', 'Selamat datang, ' . $user['nama'] . '!');
    }

    public function logout()
    {
        $this->session->destroy();
        return redirect()->to('/login')->with('success', 'Anda telah keluar dari sistem.');
    }

    public function home()
    {
        if (! $this->session->get('logged_in')) {
            return redirect()->to('/login');
        }

        return $this->redirectByRole((string) $this->session->get('role'));
    }

    private function redirectByRole(string $role)
    {
        return $role === 'pemilik'
            ? redirect()->to('/dashboard')
            : redirect()->to('/sales/pos');
    }
}
