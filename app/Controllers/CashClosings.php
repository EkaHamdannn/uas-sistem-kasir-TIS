<?php

namespace App\Controllers;

use App\Models\CashClosingModel;

class CashClosings extends BaseController
{
    private CashClosingModel $closingModel;

    public function __construct()
    {
        $this->closingModel = new CashClosingModel();
    }

    public function index()
    {
        $selectedDate = trim((string) $this->request->getGet('tanggal'));
        if ($selectedDate === '' || ! strtotime($selectedDate)) {
            $selectedDate = date('Y-m-d');
        } else {
            $selectedDate = date('Y-m-d', strtotime($selectedDate));
        }

        $existing = $this->closingModel
            ->select('cash_closings.*, users.nama AS user_name')
            ->join('users', 'users.id = cash_closings.user_id', 'left')
            ->where('cash_closings.tanggal', $selectedDate)
            ->first();

        $summary = $this->closingModel->getSummaryForDate($selectedDate);

        $history = $this->closingModel
            ->select('cash_closings.*, users.nama AS user_name')
            ->join('users', 'users.id = cash_closings.user_id', 'left')
            ->orderBy('cash_closings.tanggal', 'DESC')
            ->paginate(10);

        return view('cash_closings/index', [
            'title'        => 'Tutup Kas Harian - Toko Felisya',
            'pageTitle'    => 'Tutup Kas Harian',
            'selectedDate' => $selectedDate,
            'existing'     => $existing,
            'summary'      => $summary,
            'history'      => $history,
            'pager'        => $this->closingModel->pager,
        ]);
    }

    public function store()
    {
        $tglInput = trim((string) $this->request->getPost('tanggal'));
        $tanggal  = $tglInput !== '' ? date('Y-m-d', strtotime($tglInput)) : date('Y-m-d');

        if ($this->closingModel->isDateClosed($tanggal)) {
            return redirect()->to('/cash-closings?tanggal=' . $tanggal)
                ->with('error', 'Kas tanggal ' . tgl_indo($tanggal) . ' sudah pernah ditutup.');
        }

        $modalRaw   = trim((string) $this->request->getPost('modal_awal'));
        $fisikRaw   = trim((string) $this->request->getPost('uang_fisik'));
        $disetorRaw = trim((string) $this->request->getPost('disetor'));
        $catatan    = trim((string) $this->request->getPost('catatan'));

        if (! is_numeric($modalRaw) || (int) $modalRaw < 0) {
            return redirect()->back()->withInput()->with('error', 'Modal awal tidak valid.');
        }
        if (! is_numeric($fisikRaw) || (int) $fisikRaw < 0) {
            return redirect()->back()->withInput()->with('error', 'Uang fisik di laci tidak valid.');
        }
        if (! is_numeric($disetorRaw) || (int) $disetorRaw < 0) {
            return redirect()->back()->withInput()->with('error', 'Nominal disetor tidak valid.');
        }

        $modalAwal = (int) $modalRaw;
        $uangFisik = (int) $fisikRaw;
        $disetor   = (int) $disetorRaw;

        if ($disetor > $uangFisik) {
            return redirect()->back()->withInput()->with('error', 'Nominal disetor tidak boleh melebihi uang fisik di laci (' . rupiah($uangFisik) . ').');
        }

        // Hitung ulang di server sesuai rumus spesifikasi
        $summary       = $this->closingModel->getSummaryForDate($tanggal);
        $kasSeharusnya = $modalAwal
            + $summary['penjualan_tunai']
            - $summary['bayar_sales_tunai']
            - $summary['pengeluaran'];
        $selisih = $uangFisik - $kasSeharusnya;

        $data = [
            'user_id'        => (int) $this->session->get('user_id'),
            'tanggal'        => $tanggal,
            'modal_awal'     => $modalAwal,
            'kas_seharusnya' => $kasSeharusnya,
            'uang_fisik'     => $uangFisik,
            'selisih'        => $selisih,
            'disetor'        => $disetor,
            'catatan'        => $catatan === '' ? null : $catatan,
        ];

        if (! $this->closingModel->insert($data)) {
            return redirect()->back()->withInput()->with('errors', $this->closingModel->errors());
        }

        $closingId = (int) $this->closingModel->getInsertID();
        return redirect()->to('/cash-closings/detail/' . $closingId)
            ->with('success', 'Tutup kas tanggal ' . tgl_indo($tanggal) . ' berhasil disimpan dan data tanggal tersebut telah dikunci.');
    }

    public function detail(int $id)
    {
        $closing = $this->closingModel
            ->select('cash_closings.*, users.nama AS user_name')
            ->join('users', 'users.id = cash_closings.user_id', 'left')
            ->where('cash_closings.id', $id)
            ->first();

        if (! $closing) {
            return redirect()->to('/cash-closings')->with('error', 'Data tutup kas tidak ditemukan.');
        }

        $summary = $this->closingModel->getSummaryForDate($closing['tanggal']);

        return view('cash_closings/detail', [
            'title'     => 'Rekap Tutup Kas ' . tgl_indo($closing['tanggal']),
            'pageTitle' => 'Rekap Tutup Kas - ' . tgl_indo($closing['tanggal']),
            'closing'   => $closing,
            'summary'   => $summary,
        ]);
    }
}
