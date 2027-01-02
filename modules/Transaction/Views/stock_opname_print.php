<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Stock Opname - <?= esc($header->kode_opname) ?></title>
    <style>
        @page { margin: 14mm 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10px; color: #111827; margin: 0; }
        .header-wrap { width: 100%; border-bottom: 2px solid #111827; padding-bottom: 6px; margin-bottom: 10px; }
        .header-wrap table { width: 100%; border-collapse: collapse; }
        .company-name { font-size: 14px; font-weight: bold; text-transform: uppercase; }
        .doc-title { font-size: 13px; font-weight: bold; text-align: right; text-transform: uppercase; }
        .status-badge { display: inline-block; padding: 2px 7px; font-size: 9px; font-weight: bold; border-radius: 3px; margin-top: 3px; }
        .status-draft { background: #fef3c7; color: #92400e; border: 1px solid #f59e0b; }
        .status-approved { background: #d1fae5; color: #065f46; border: 1px solid #10b981; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 9.5px; }
        .meta-table td { padding: 2px 4px; vertical-align: top; }
        .data-table { width: 100%; border-collapse: collapse; font-size: 9px; }
        .data-table th { background: #f3f4f6; border: 1px solid #374151; padding: 5px 4px; text-align: left; font-weight: bold; }
        .data-table td { border: 1px solid #9ca3af; padding: 4px; vertical-align: middle; }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .fw-bold { font-weight: bold; }
        .plus { color: #047857; font-weight: bold; }
        .minus { color: #b91c1c; font-weight: bold; }
        .sign-table { width: 100%; border-collapse: collapse; margin-top: 24px; font-size: 9.5px; }
        .sign-table td { width: 33.33%; text-align: center; vertical-align: top; }
        .sign-space { height: 48px; }
        .footer-info { margin-top: 10px; font-size: 8px; color: #6b7280; text-align: right; }
    </style>
</head>
<body>
<?php
$bulanNames = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
$isApproved = ((int)$header->status === 1);
$totalMasuk = 0;
$totalKeluar = 0;
?>
<div class="header-wrap">
    <table>
        <tr>
            <td style="width:60%; vertical-align:top;">
                <div class="company-name">PT CITRA JAYA KNITTING</div>
                <div style="font-size:9px; color:#4b5563;">Penyesuaian &amp; Stock Opname Persediaan</div>
            </td>
            <td style="width:40%; text-align:right; vertical-align:top;">
                <div class="doc-title">BERITA ACARA STOCK OPNAME</div>
                <span class="status-badge <?= $isApproved ? 'status-approved' : 'status-draft' ?>">
                    <?= $isApproved ? 'APPROVED' : 'DRAFT' ?>
                </span>
            </td>
        </tr>
    </table>
</div>

<table class="meta-table">
    <tr>
        <td style="width:14%; font-weight:bold;">No. Dokumen</td>
        <td style="width:36%;">: <?= esc($header->kode_opname) ?></td>
        <td style="width:14%; font-weight:bold;">Gudang</td>
        <td style="width:36%;">: <?= esc($header->nama_gudang) ?></td>
    </tr>
    <tr>
        <td style="font-weight:bold;">Tanggal</td>
        <td>: <?= date('d/m/Y', strtotime($header->tanggal)) ?></td>
        <td style="font-weight:bold;">Jenis Barang</td>
        <td>: <?= esc($header->nama_jenis_barang) ?></td>
    </tr>
    <tr>
        <td style="font-weight:bold;">Periode</td>
        <td>: <?= ($bulanNames[(int)$header->bulan] ?? $header->bulan) . ' ' . (int)$header->tahun ?></td>
        <td style="font-weight:bold;">Keterangan</td>
        <td>: <?= esc($header->keterangan ?: '-') ?></td>
    </tr>
</table>

<table class="data-table">
    <thead>
        <tr>
            <th class="text-center" style="width:4%;">No</th>
            <th style="width:30%;">Barang</th>
            <th style="width:9%;">Lot</th>
            <th class="text-center" style="width:6%;">Pack</th>
            <th class="text-center" style="width:6%;">Sat</th>
            <th class="text-right" style="width:10%;">Qty Akhir</th>
            <th class="text-right" style="width:10%;">Qty Fisik</th>
            <th class="text-right" style="width:10%;">Selisih</th>
            <th style="width:15%;">Keterangan</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($details)) : ?>
            <tr>
                <td colspan="9" class="text-center" style="padding:14px; color:#6b7280;">
                    Tidak ada item yang memiliki selisih penyesuaian.
                </td>
            </tr>
        <?php else : ?>
            <?php foreach ($details as $idx => $d) :
                $sel = (float)$d->selisih;
                if ($sel > 0) $totalMasuk += $sel;
                if ($sel < 0) $totalKeluar += abs($sel);
                $selSign = $sel > 0 ? '+' : '-';
                $selCls  = $sel > 0 ? 'plus' : 'minus';
            ?>
            <tr>
                <td class="text-center"><?= $idx + 1 ?></td>
                <td><strong><?= esc($d->kode_barang) ?></strong> - <?= esc($d->nama_barang) ?></td>
                <td><?= esc($d->lot_no) ?></td>
                <td class="text-center"><?= esc($d->pack_name) ?></td>
                <td class="text-center"><?= esc($d->nama_satuan) ?></td>
                <td class="text-right"><?= number_format((float)$d->qty_sistem, 2, ',', '.') ?></td>
                <td class="text-right"><?= number_format((float)$d->qty_fisik, 2, ',', '.') ?></td>
                <td class="text-right <?= $selCls ?>"><?= $selSign . number_format(abs($sel), 2, ',', '.') ?></td>
                <td><?= esc($d->keterangan ?: '-') ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
    <?php if (!empty($details)) : ?>
    <tfoot>
        <tr style="background:#f9fafb; font-weight:bold;">
            <td colspan="7" class="text-right">Total Penyesuaian (<?= count($details) ?> Item):</td>
            <td class="text-right">
                <span class="plus">+<?= number_format($totalMasuk, 2, ',', '.') ?></span> /
                <span class="minus">-<?= number_format($totalKeluar, 2, ',', '.') ?></span>
            </td>
            <td></td>
        </tr>
    </tfoot>
    <?php endif; ?>
</table>

<table class="sign-table">
    <tr>
        <td>
            Dibuat Oleh,
            <div class="sign-space"></div>
            ( ____________________ )<br>Admin Gudang / Keuangan
        </td>
        <td>
            Diperiksa Oleh,
            <div class="sign-space"></div>
            ( ____________________ )<br>Kepala Gudang
        </td>
        <td>
            Disetujui Oleh,
            <div class="sign-space"></div>
            ( ____________________ )<br>Pimpinan
        </td>
    </tr>
</table>

<div class="footer-info">
    Dicetak pada: <?= date('d/m/Y H:i:s') ?>
</div>
</body>
</html>
