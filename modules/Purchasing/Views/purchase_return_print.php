<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Retur Pembelian - <?= esc($header->kode_retur) ?></title>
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
        .sign-table { width: 100%; border-collapse: collapse; margin-top: 24px; font-size: 9.5px; }
        .sign-table td { width: 33.33%; text-align: center; vertical-align: top; }
        .sign-space { height: 48px; }
        .footer-info { margin-top: 10px; font-size: 8px; color: #6b7280; text-align: right; }
    </style>
</head>
<body>
<?php $isApproved = ((int)$header->status === 1); ?>
<div class="header-wrap">
    <table>
        <tr>
            <td style="width:60%; vertical-align:top;">
                <div class="company-name">PT CITRA JAYA KNITTING</div>
                <div style="font-size:9px; color:#4b5563;">Nota Retur Pembelian (Debit Note)</div>
            </td>
            <td style="width:40%; text-align:right; vertical-align:top;">
                <div class="doc-title">RETUR PEMBELIAN</div>
                <span class="status-badge <?= $isApproved ? 'status-approved' : 'status-draft' ?>">
                    <?= $isApproved ? 'APPROVED' : 'DRAFT' ?>
                </span>
            </td>
        </tr>
    </table>
</div>

<table class="meta-table">
    <tr>
        <td style="width:15%; font-weight:bold;">No. Retur</td>
        <td style="width:35%;">: <?= esc($header->kode_retur) ?></td>
        <td style="width:15%; font-weight:bold;">Supplier</td>
        <td style="width:35%;">: <?= esc($header->nama_vendor) ?></td>
    </tr>
    <tr>
        <td style="font-weight:bold;">Tanggal</td>
        <td>: <?= date('d/m/Y', strtotime($header->tanggal)) ?></td>
        <td style="font-weight:bold;">No. Receive / PO</td>
        <td>: <?= esc($header->rec_no) ?> / <?= esc($header->po_no) ?></td>
    </tr>
    <tr>
        <td style="font-weight:bold;">Keterangan</td>
        <td colspan="3">: <?= esc($header->keterangan ?: '-') ?></td>
    </tr>
</table>

<table class="data-table">
    <thead>
        <tr>
            <th class="text-center" style="width:4%;">No</th>
            <th style="width:28%;">Barang</th>
            <th style="width:12%;">Gudang</th>
            <th style="width:9%;">Lot</th>
            <th class="text-center" style="width:6%;">Pack</th>
            <th class="text-right" style="width:9%;">Qty Retur</th>
            <th class="text-right" style="width:11%;">Harga</th>
            <th class="text-right" style="width:12%;">Subtotal</th>
            <th style="width:9%;">Ket</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($details as $idx => $d) : ?>
        <tr>
            <td class="text-center"><?= $idx + 1 ?></td>
            <td><strong><?= esc($d->kode_barang) ?></strong> - <?= esc($d->nama_barang) ?></td>
            <td><?= esc($d->nama_gudang) ?></td>
            <td><?= esc($d->lot_no) ?></td>
            <td class="text-center"><?= esc($d->pack_name) ?></td>
            <td class="text-right"><?= number_format((float)$d->qty_retur, 2, ',', '.') ?> <?= esc($d->nama_satuan) ?></td>
            <td class="text-right">Rp <?= number_format((float)$d->price, 0, ',', '.') ?></td>
            <td class="text-right">Rp <?= number_format((float)$d->subtotal, 0, ',', '.') ?></td>
            <td><?= esc($d->keterangan ?: '-') ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr style="background:#f9fafb; font-weight:bold;">
            <td colspan="7" class="text-right">Total Nilai Retur:</td>
            <td class="text-right">Rp <?= number_format((float)$header->total_retur, 0, ',', '.') ?></td>
            <td></td>
        </tr>
    </tfoot>
</table>

<table class="sign-table">
    <tr>
        <td>Dibuat Oleh,<div class="sign-space"></div>( ____________________ )<br>Admin Pembelian</td>
        <td>Disetujui Oleh,<div class="sign-space"></div>( ____________________ )<br>Pimpinan</td>
        <td>Diterima Supplier,<div class="sign-space"></div>( ____________________ )<br><?= esc($header->nama_vendor) ?></td>
    </tr>
</table>

<div class="footer-info">Dicetak pada: <?= date('d/m/Y H:i:s') ?></div>
</body>
</html>
