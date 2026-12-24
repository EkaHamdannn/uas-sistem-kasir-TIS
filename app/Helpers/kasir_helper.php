<?php

if (! function_exists('rupiah')) {
    function rupiah(int|float|string|null $angka, bool $prefix = true): string
    {
        $val = (int) round((float) ($angka ?? 0));
        $formatted = number_format(abs($val), 0, ',', '.');
        $sign = $val < 0 ? '-' : '';
        return $prefix ? ($sign . 'Rp ' . $formatted) : ($sign . $formatted);
    }
}

if (! function_exists('label_metode_bayar')) {
    function label_metode_bayar(?string $metode): string
    {
        return match ($metode) {
            'tunai'    => 'Tunai',
            'transfer' => 'Transfer',
            'ewallet'  => 'DANA/E-Wallet',
            default    => '-',
        };
    }
}

if (! function_exists('tgl_indo')) {
    function tgl_indo(?string $datetime, bool $withTime = false): string
    {
        if (! $datetime) {
            return '-';
        }
        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }
        $bulan = [
            1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
        ];
        $str = date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
        if ($withTime) {
            $str .= ' ' . date('H:i', $ts);
        }
        return $str;
    }
}
