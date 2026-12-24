<?php

namespace App\Controllers;

use App\Models\CashClosingModel;
use App\Models\ExpenseModel;

class Expenses extends BaseController
{
    private ExpenseModel $expenseModel;
    private CashClosingModel $closingModel;

    public function __construct()
    {
        $this->expenseModel = new ExpenseModel();
        $this->closingModel = new CashClosingModel();
    }

    public function index()
    {
        $start    = trim((string) $this->request->getGet('start'));
        $end      = trim((string) $this->request->getGet('end'));
        $kategori = trim((string) $this->request->getGet('kategori'));

        $builder = $this->expenseModel
            ->select('expenses.*, users.nama AS user_name')
            ->join('users', 'users.id = expenses.user_id', 'left')
            ->orderBy('expenses.tanggal', 'DESC')
            ->orderBy('expenses.id', 'DESC');

        if ($start !== '') {
            $builder->where('DATE(expenses.tanggal) >=', $start);
        }
        if ($end !== '') {
            $builder->where('DATE(expenses.tanggal) <=', $end);
        }
        if ($kategori !== '') {
            $builder->where('expenses.kategori', $kategori);
        }

        $expenses = $builder->paginate(15);
        $pager    = $this->expenseModel->pager;

        // Total pengeluaran terfilter
        $sumBuilder = $this->expenseModel->selectSum('jumlah');
        if ($start !== '') {
            $sumBuilder->where('DATE(tanggal) >=', $start);
        }
        if ($end !== '') {
            $sumBuilder->where('DATE(tanggal) <=', $end);
        }
        if ($kategori !== '') {
            $sumBuilder->where('kategori', $kategori);
        }
        $totalFiltered = (int) ($sumBuilder->first()['jumlah'] ?? 0);

        // Tandai tanggal yang sudah ditutup
        $closedDates = [];
        $allClosed   = $this->closingModel->select('tanggal')->findAll();
        foreach ($allClosed as $c) {
            $closedDates[$c['tanggal']] = true;
        }

        return view('expenses/index', [
            'title'         => 'Pengeluaran Toko - Toko Felisya',
            'pageTitle'     => 'Pengeluaran Operasional',
            'expenses'      => $expenses,
            'pager'         => $pager,
            'totalFiltered' => $totalFiltered,
            'start'         => $start,
            'end'           => $end,
            'kategori'      => $kategori,
            'closedDates'   => $closedDates,
            'categories'    => ['Plastik', 'Operasional', 'Listrik & Air', 'Kebersihan', 'Transport', 'Lainnya'],
        ]);
    }

    public function store()
    {
        $tglInput = trim((string) $this->request->getPost('tanggal'));
        $dateOnly = $tglInput !== '' ? date('Y-m-d', strtotime($tglInput)) : date('Y-m-d');

        if ($this->closingModel->isDateClosed($dateOnly)) {
            return redirect()->back()->withInput()->with('error', 'Kas tanggal ' . tgl_indo($dateOnly) . ' sudah ditutup. Pengeluaran tidak dapat ditambahkan.');
        }

        $data = [
            'user_id'    => (int) $this->session->get('user_id'),
            'tanggal'    => $dateOnly . ' ' . date('H:i:s'),
            'kategori'   => trim((string) $this->request->getPost('kategori')),
            'keterangan' => trim((string) $this->request->getPost('keterangan')),
            'jumlah'     => trim((string) $this->request->getPost('jumlah')),
        ];

        if (! $this->expenseModel->insert($data)) {
            return redirect()->back()->withInput()->with('errors', $this->expenseModel->errors());
        }

        return redirect()->to('/expenses')->with('success', 'Pengeluaran berhasil dicatat.');
    }

    public function edit(int $id)
    {
        $expense = $this->expenseModel->find($id);
        if (! $expense) {
            return redirect()->to('/expenses')->with('error', 'Data pengeluaran tidak ditemukan.');
        }

        $oldDate = date('Y-m-d', strtotime($expense['tanggal']));
        if ($this->closingModel->isDateClosed($oldDate)) {
            return redirect()->to('/expenses')->with('error', 'Kas tanggal ' . tgl_indo($oldDate) . ' sudah ditutup. Pengeluaran tidak dapat diubah.');
        }

        return view('expenses/edit', [
            'title'      => 'Ubah Pengeluaran - Toko Felisya',
            'pageTitle'  => 'Ubah Pengeluaran',
            'expense'    => $expense,
            'categories' => ['Plastik', 'Operasional', 'Listrik & Air', 'Kebersihan', 'Transport', 'Lainnya'],
        ]);
    }

    public function update(int $id)
    {
        $expense = $this->expenseModel->find($id);
        if (! $expense) {
            return redirect()->to('/expenses')->with('error', 'Data pengeluaran tidak ditemukan.');
        }

        $oldDate = date('Y-m-d', strtotime($expense['tanggal']));
        if ($this->closingModel->isDateClosed($oldDate)) {
            return redirect()->to('/expenses')->with('error', 'Kas tanggal ' . tgl_indo($oldDate) . ' sudah ditutup. Data tidak dapat diubah.');
        }

        $tglInput = trim((string) $this->request->getPost('tanggal'));
        $newDate  = $tglInput !== '' ? date('Y-m-d', strtotime($tglInput)) : $oldDate;
        if ($this->closingModel->isDateClosed($newDate)) {
            return redirect()->back()->withInput()->with('error', 'Kas tanggal ' . tgl_indo($newDate) . ' sudah ditutup. Tidak dapat dipindahkan ke tanggal tersebut.');
        }

        $timePart = date('H:i:s', strtotime($expense['tanggal']));
        $data     = [
            'user_id'    => (int) $expense['user_id'],
            'tanggal'    => $newDate . ' ' . $timePart,
            'kategori'   => trim((string) $this->request->getPost('kategori')),
            'keterangan' => trim((string) $this->request->getPost('keterangan')),
            'jumlah'     => trim((string) $this->request->getPost('jumlah')),
        ];

        if (! $this->expenseModel->update($id, $data)) {
            return redirect()->back()->withInput()->with('errors', $this->expenseModel->errors());
        }

        return redirect()->to('/expenses')->with('success', 'Pengeluaran berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $expense = $this->expenseModel->find($id);
        if (! $expense) {
            return redirect()->to('/expenses')->with('error', 'Data pengeluaran tidak ditemukan.');
        }

        $oldDate = date('Y-m-d', strtotime($expense['tanggal']));
        if ($this->closingModel->isDateClosed($oldDate)) {
            return redirect()->to('/expenses')->with('error', 'Kas tanggal ' . tgl_indo($oldDate) . ' sudah ditutup. Pengeluaran tidak dapat dihapus.');
        }

        $this->expenseModel->delete($id);
        return redirect()->to('/expenses')->with('success', 'Pengeluaran berhasil dihapus.');
    }
}
