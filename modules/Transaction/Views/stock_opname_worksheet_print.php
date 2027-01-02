<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kertas Kerja Stock Opname</title>
    <style>
        @page { margin: 12mm 10mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 9.5px; color: #111827; margin: 0; }
        .header-wrap { width: 100%; border-bottom: 2px solid #111827; padding-bottom: 5px; margin-bottom: 8px; }
        .header-wrap table { width: 100%; border-collapse: collapse; }
        .company-name { font-size: 13px; font-weight: bold; text-transform: uppercase; }
        .doc-title { font-size: 12px; font-weight: bold; text-align: right; text-transform: uppercase; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 9px; }
        .meta-table td { padding: 2px 4px; vertical-align: top; }
        .data-table { width: 100%; border-collapse: collapse; font-size: 8.5px; }
        .data-table th { background: #f3f4f6; border: 1px solid #374151; padding: 5px 4px; text-align: left; font-weight: bold; }
        .data-table td { border: 1px solid #9ca3af; padding: 6px 4px; vertical-align: middle; }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .sign-table { width: 100%; border-collapse: collapse; margin-top: 22px; font-size: 9px; }
        .sign-table td { width: 33.33%; text-align: center; vertical-align: top; }
        .sign-space { height: 45px; }
        .footer-info { margin-top: 8px; font-size: 8px; color: #6b7280; text-align: right; }
    </style>
</head>
<body>
<?php
$bulanNames = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
?>
<div class="header-wrap">
    <table>
        <tr>
            <td style="width:60%; vertical-align:top;">
                <div class="company-name">PT CITRA JAYA KNITTING</div>
                <div style="font-size:8.5px; color:#4b5563;">Formulir Penghitungan Fisik Gudang</div>
            </td>
            <td style="width:40%; text-align:right; vertical-align:top;">
                <div class="doc-title">KERTAS KERJA STOCK OPNAME</div>
                <div style="font-size:8.5px; color:#4b5563;">Total Item: <?= count($items) ?> baris</div>
            </td>
        </tr>
    </table>
</div>

<table class="meta-table">
    <tr>
        <td style="width:14%; font-weight:bold;">No. Dokumen</td>
        <td style="width:36%;">: <?= esc($meta['kode_opname']) ?></td>
        <td style="width:14%; font-weight:bold;">Gudang</td>
        <td style="width:36%;">: <?= esc($meta['nama_gudang']) ?></td>
    </tr>
    <tr>
        <td style="font-weight:bold;">Tanggal</td>
        <td>: <?= date('d/m/Y', strtotime($meta['tanggal'])) ?></td>
        <td style="font-weight:bold;">Jenis Barang</td>
        <td>: <?= esc($meta['nama_jenis_barang']) ?></td>
    </tr>
    <tr>
        <td style="font-weight:bold;">Periode</td>
        <td>: <?= ($bulanNames[(int)$meta['bulan']] ?? $meta['bulan']) . ' ' . (int)$meta['tahun'] ?></td>
        <td style="font-weight:bold;">Keterangan</td>
        <td>: <?= esc($meta['keterangan']) ?></td>
    </tr>
</table>

<table class="data-table">
    <thead>
        <tr>
            <th class="text-center" style="width:4%;">No</th>
            <th style="width:30%;">Barang</th>
            <th style="width:9%;">Lot</th>
            <th class="text-center" style="width:6%;">Pack</th>
            <th class="text-right" style="width:10%;">Qty Akhir</th>
            <th class="text-center" style="width:13%;">Qty Fisik</th>
            <th class="text-center" style="width:10%;">Selisih</th>
            <th style="width:18%;">Keterangan</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($items)) : ?>
            <tr>
                <td colspan="8" class="text-center" style="padding:14px; color:#6b7280;">
                    Tidak ada barang yang dipilih.
                </td>
            </tr>
        <?php else : ?>
            <?php foreach ($items as $idx => $it) : ?>
            <tr>
                <td class="text-center"><?= $idx + 1 ?></td>
                <td><strong><?= esc($it['kode_barang'] ?? '') ?></strong> - <?= esc($it['nama_barang'] ?? '') ?></td>
                <td><?= esc($it['lot_no'] ?? '-') ?></td>
                <td class="text-center"><?= esc($it['pack_name'] ?? '-') ?></td>
                <td class="text-right"><?= number_format((float)($it['qty_akhir'] ?? 0), 2, ',', '.') ?></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<table class="sign-table">
    <tr>
        <td>
            Petugas Hitung,
            <div class="sign-space"></div>
            ( ____________________ )<br>Bagian Gudang
        </td>
        <td>
            Diperiksa Oleh,
            <div class="sign-space"></div>
            ( ____________________ )<br>Kepala Gudang
        </td>
        <td>
            Diketahui Oleh,
            <div class="sign-space"></div>
            ( ____________________ )<br>Admin / Keuangan
        </td>
    </tr>
</table>

<div class="footer-info">
    Dicetak pada: <?= date('d/m/Y H:i:s') ?>
</div>
</body>
</html>
