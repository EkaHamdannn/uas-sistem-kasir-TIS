<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Struk <?= esc($sale['no_faktur']) ?></title>
    <style>
        @page {
            size: 58mm auto;
            margin: 0;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "Courier New", Courier, monospace;
            font-size: 11px;
            line-height: 1.35;
            color: #000;
            background: #f1f5f9;
            margin: 0;
            padding: 16px 0;
        }
        .receipt {
            width: 58mm;
            margin: 0 auto;
            background: #fff;
            padding: 4mm 3mm;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.12);
        }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .line {
            border-top: 1px dashed #000;
            margin: 5px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        td {
            vertical-align: top;
            padding: 1px 0;
        }
        .actions {
            width: 58mm;
            margin: 10px auto 0;
            text-align: center;
        }
        .actions button, .actions a {
            display: inline-block;
            padding: 6px 12px;
            margin: 2px;
            font-family: system-ui, sans-serif;
            font-size: 12px;
            border: 1px solid #334155;
            background: #2563eb;
            color: #fff;
            text-decoration: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .actions a {
            background: #fff;
            color: #334155;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .receipt {
                box-shadow: none;
                width: 58mm;
                padding: 2mm 2mm;
            }
            .actions {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="center">
            <div class="bold" style="font-size:13px;">TOKO FELISYA</div>
            <div>Jl. Raya Bandar Krajan</div>
            <div>Bandar, Pacitan</div>
        </div>

        <div class="line"></div>

        <table>
            <tr>
                <td>No</td>
                <td class="right"><?= esc($sale['no_faktur']) ?></td>
            </tr>
            <tr>
                <td>Tgl</td>
                <td class="right"><?= date('d/m/Y H:i', strtotime($sale['tanggal'])) ?></td>
            </tr>
            <tr>
                <td>Kasir</td>
                <td class="right"><?= esc($sale['cashier_name'] ?? '-') ?></td>
            </tr>
        </table>

        <?php if ($sale['status'] === 'batal'): ?>
            <div class="line"></div>
            <div class="center bold">*** TRANSAKSI BATAL ***</div>
        <?php endif; ?>

        <div class="line"></div>

        <table>
            <?php foreach ($details as $d): ?>
                <tr>
                    <td colspan="2" class="bold"><?= esc($d['product_name']) ?></td>
                </tr>
                <tr>
                    <td><?= (int) $d['qty'] ?> <?= esc($d['satuan']) ?> x <?= number_format((int) $d['harga_satuan'], 0, ',', '.') ?></td>
                    <td class="right"><?= number_format((int) $d['subtotal'], 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
        </table>

        <div class="line"></div>

        <table>
            <tr class="bold">
                <td>TOTAL</td>
                <td class="right">Rp <?= number_format((int) $sale['total'], 0, ',', '.') ?></td>
            </tr>
            <tr>
                <td><?= esc(label_metode_bayar($sale['metode_bayar'])) ?></td>
                <td class="right">Rp <?= number_format((int) $sale['bayar'], 0, ',', '.') ?></td>
            </tr>
            <tr>
                <td>KEMBALI</td>
                <td class="right">Rp <?= number_format((int) $sale['kembalian'], 0, ',', '.') ?></td>
            </tr>
        </table>

        <div class="line"></div>

        <div class="center" style="margin-top:6px;">
            Terima kasih telah berbelanja<br>
            di Toko Felisya!
        </div>
    </div>

    <div class="actions">
        <button type="button" onclick="window.print()">Cetak Struk</button>
        <a href="<?= site_url('sales/pos') ?>">Kasir Baru</a>
    </div>
</body>
</html>
