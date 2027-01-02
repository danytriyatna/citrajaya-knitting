<?= $this->extend('template'); ?>

<?= $this->section('content'); ?>
<?php
$isSaved    = ($header && (int)$header->id > 0);
$isApproved = ($header && (int)$header->status === 1);
$curTanggal = $header ? date('Y-m-d', strtotime($header->tanggal)) : date('Y-m-d');
?>
<div class="container-fluid">
  <div class="row page-titles">
    <div class="col-md-5 align-self-center">
      <h4 class="text-themecolor"><?= $titlehead ?></h4>
    </div>
    <div class="col-md-7 align-self-center text-right">
      <div class="d-flex justify-content-end align-items-center">
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><?= $name_app ?></li>
          <li class="breadcrumb-item"><a href="/purchasing/purchase-return">Retur Pembelian</a></li>
          <li class="breadcrumb-item active"><?= $header ? esc($header->kode_retur) : 'Baru' ?></li>
        </ol>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-body">
      <input type="hidden" id="id_header" value="<?= (int)$id_header ?>">
      <input type="hidden" id="is_approved" value="<?= $isApproved ? '1' : '0' ?>">
      <input type="hidden" id="id_receive" value="<?= $header ? (int)$header->id_receive : 0 ?>">
      <input type="hidden" id="id_po" value="<?= $header ? (int)$header->id_po : 0 ?>">
      <input type="hidden" id="id_vendor" value="<?= $header ? (int)$header->id_vendor : 0 ?>">
      <input type="hidden" id="saved_details_json" value="<?= esc(json_encode($details)) ?>">

      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2 border-bottom">
        <div>
          <span class="fw-bold me-2">No. Retur:</span>
          <span class="badge bg-dark fs-6"><?= $header ? esc($header->kode_retur) : 'Draft Baru (Otomatis)' ?></span>
          <?php if ($isApproved) : ?>
            <span class="badge bg-success ms-2">Approved</span>
            <?php $sisaKredit = max(0, (float)$header->kredit_tersedia - (float)$header->kredit_terpakai); ?>
            <?php if ($sisaKredit > 0.001) : ?>
              <span class="badge bg-info text-dark ms-1">Kredit Tersedia: Rp <?= number_format($sisaKredit, 0, ',', '.') ?></span>
            <?php endif; ?>
          <?php elseif ($isSaved) : ?>
            <span class="badge bg-warning text-dark ms-2">Draft</span>
          <?php endif; ?>
        </div>
        <div class="d-flex gap-2">
          <a href="/purchasing/purchase-return" class="btn btn-sm btn-secondary"><i class="fa fa-arrow-left me-1"></i> Kembali</a>
          <?php if ($isSaved) : ?>
            <a href="/purchasing/purchase-return/print/<?= encrypt($id_header) ?>" target="_blank" class="btn btn-sm btn-info text-white">
              <i class="fa fa-print me-1"></i> Cetak PDF
            </a>
          <?php endif; ?>
          <?php if (!$isApproved) : ?>
            <button type="button" id="btn-save-return" class="btn btn-sm btn-primary">
              <i class="fa fa-save me-1"></i> Simpan Draft
            </button>
          <?php endif; ?>
          <?php if ($isSaved && !$isApproved) : ?>
            <button type="button" id="btn-approve-return" class="btn btn-sm btn-success">
              <i class="fa fa-check-circle me-1"></i> Approve &amp; Posting
            </button>
          <?php endif; ?>
        </div>
      </div>

      <div class="row g-2 mb-3">
        <div class="col-md-4">
          <label class="form-label small fw-semibold mb-1">Referensi Receive Item (REC)</label>
          <div class="input-group input-group-sm">
            <input type="text" id="rec_no_display" class="form-control bg-light" readonly placeholder="Pilih Receive Item..."
                   value="<?= $header ? esc($header->rec_no) : '' ?>">
            <?php if (!$isSaved && !$isApproved) : ?>
              <button type="button" id="btn-pick-receive" class="btn btn-outline-primary"><i class="ti-search"></i> Pilih</button>
            <?php endif; ?>
          </div>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold mb-1">No. PO</label>
          <input type="text" id="po_no_display" class="form-control form-control-sm bg-light" readonly value="<?= $header ? esc($header->po_no) : '' ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold mb-1">Vendor / Supplier</label>
          <input type="text" id="vendor_display" class="form-control form-control-sm bg-light" readonly value="<?= $header ? esc($header->nama_vendor) : '' ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label small fw-semibold mb-1">Tanggal Retur</label>
          <input type="date" id="retur_tanggal" class="form-control form-control-sm" value="<?= esc($curTanggal) ?>" <?= $isApproved ? 'disabled' : '' ?>>
        </div>
        <div class="col-md-9">
          <label class="form-label small fw-semibold mb-1">Keterangan / Alasan Retur</label>
          <input type="text" id="retur_keterangan" class="form-control form-control-sm" placeholder="Contoh: Barang cacat / tidak sesuai warna..."
                 value="<?= $header ? esc($header->keterangan) : '' ?>" <?= $isApproved ? 'disabled' : '' ?>>
        </div>
        <div class="col-md-3 text-md-end d-flex flex-column justify-content-end">
          <div class="small text-muted">Total Nilai Retur:</div>
          <div class="fs-5 fw-bold text-danger" id="total-retur-display">Rp <?= $header ? number_format((float)$header->total_retur, 0, ',', '.') : '0' ?></div>
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-sm table-bordered table-hover align-middle mb-0" id="tbl-return-detail">
          <thead class="table-light">
            <tr>
              <th class="text-center" style="width:45px;">No</th>
              <th>Barang</th>
              <th style="width:110px;">Gudang</th>
              <th style="width:90px;">Lot</th>
              <th class="text-center" style="width:65px;">Pack</th>
              <th class="text-end" style="width:95px;">Qty Sisa REC</th>
              <th class="text-end" style="width:115px;">Qty Retur</th>
              <th class="text-end" style="width:110px;">Harga</th>
              <th class="text-end" style="width:120px;">Subtotal</th>
              <th style="width:180px;">Keterangan</th>
            </tr>
          </thead>
          <tbody>
            <tr><td colspan="10" class="text-center text-muted py-4">Pilih dokumen Receive Item terlebih dahulu.</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal Pilih Receive Item -->
<div class="modal fade" id="modal-pick-receive" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header py-2">
        <h5 class="modal-title">Pilih Dokumen Receive Item (Approved)</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="text" id="search-receive-modal" class="form-control form-control-sm mb-2" placeholder="Cari No. Receive / No. PO / Vendor...">
        <div class="table-responsive" style="max-height: 55vh; overflow-y: auto;">
          <table class="table table-sm table-bordered table-hover mb-0" id="tbl-receive-modal">
            <thead class="table-light sticky-top">
              <tr>
                <th>No. Receive</th>
                <th>Tgl Receive</th>
                <th>No. PO</th>
                <th>Vendor</th>
                <th class="text-end">Total PO</th>
                <th class="text-end">Sudah Bayar</th>
                <th class="text-center">Aksi</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection('content'); ?>

<?= $this->section('script'); ?>
<script src="script/app/purchasing/purchase_return/form.js?v=<?= time() ?>"></script>
<?= $this->endSection('script'); ?>
