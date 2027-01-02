<?= $this->extend('template'); ?>

<?= $this->section('content'); ?>
<?php
$isApproved = ($header && (int)$header->status === 1);
$isDraftSaved = ($header && (int)$header->id > 0);
$bulanNames = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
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
          <li class="breadcrumb-item"><a href="/trans/stock-opname">Stock Opname</a></li>
          <li class="breadcrumb-item active"><?= $header ? $header->kode_opname : 'Baru' ?></li>
        </ol>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-body">
      <input type="hidden" id="id_header" value="<?= (int)$id_header ?>">
      <input type="hidden" id="is_approved" value="<?= $isApproved ? '1' : '0' ?>">

      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2 border-bottom">
        <div>
          <span class="fw-bold me-2">No. Dokumen:</span>
          <span id="kode-opname-badge" class="badge bg-dark fs-6"><?= $header ? esc($header->kode_opname) : 'Draft Baru (Otomatis)' ?></span>
          <?php if ($isApproved) : ?>
            <span class="badge bg-success ms-2">Approved (Terkunci)</span>
          <?php else : ?>
            <span id="autosave-status" class="badge bg-light text-muted border ms-2">Siap (Auto-Simpan Aktif)</span>
          <?php endif; ?>
        </div>
        <div class="d-flex gap-2">
          <a href="/trans/stock-opname" class="btn btn-sm btn-secondary"><i class="fa fa-arrow-left me-1"></i> Kembali</a>
          <?php if (!$isApproved) : ?>
            <button type="button" id="btn-print-worksheet" class="btn btn-sm btn-dark">
              <i class="fa fa-file-pdf me-1"></i> Print Kertas Kerja
            </button>
          <?php endif; ?>
          <a href="<?= $isDraftSaved ? ('/trans/stock-opname/print/' . encrypt($id_header)) : '#' ?>" target="_blank" id="btn-print-opname"
             class="btn btn-sm btn-info text-white <?= $isDraftSaved ? '' : 'd-none' ?>">
            <i class="fa fa-print me-1"></i> Print Stock Opname
          </a>
          <?php if (!$isApproved) : ?>
            <button type="button" id="btn-cancel-opname" class="btn btn-sm btn-danger">
              <i class="fa fa-times-circle me-1"></i> Batalkan Draft
            </button>
            <button type="button" id="btn-save-draft" class="btn btn-sm btn-primary">
              <i class="fa fa-save me-1"></i> Simpan Draft
            </button>
          <?php endif; ?>
          <?php if (!$isApproved && $can_approve) : ?>
            <button type="button" id="btn-approve-opname" class="btn btn-sm btn-success <?= $isDraftSaved ? '' : 'd-none' ?>">
              <i class="fa fa-check-circle me-1"></i> Approve &amp; Posting Stok
            </button>
          <?php endif; ?>
        </div>
      </div>

      <div class="row g-2 mb-3">
        <div class="col-md-3">
          <label class="form-label small fw-semibold mb-1">Gudang</label>
          <select id="id_gudang" class="form-select form-select-sm select2" data-user-perusahaan="<?= (int)$user_perusahaan ?>" <?= ($isDraftSaved || $isApproved) ? 'disabled' : '' ?>>
            <?php foreach ($gudang_list as $g) : ?>
              <option value="<?= (int)$g['id'] ?>" <?= ($header && (int)$header->id_gudang === (int)$g['id']) ? 'selected' : '' ?>>
                <?= esc($g['nama_gudang']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label small fw-semibold mb-1">Jenis Barang</label>
          <select id="id_jenis_barang" class="form-select form-select-sm select2" <?= ($isDraftSaved || $isApproved) ? 'disabled' : '' ?>>
            <option value="">-- Semua Jenis Barang --</option>
            <?php foreach ($jenis_barang_list as $jb) : ?>
              <option value="<?= (int)$jb['id'] ?>" <?= ($header && (int)$header->id_jenis_barang === (int)$jb['id']) ? 'selected' : '' ?>>
                <?= esc($jb['nama_jenis_barang']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-2">
          <label class="form-label small fw-semibold mb-1">Bulan (Terkunci)</label>
          <input type="text" class="form-control form-control-sm bg-light" value="<?= $bulanNames[$cur_bulan] ?? $cur_bulan ?>" readonly disabled>
          <input type="hidden" id="opname_bulan" value="<?= (int)$cur_bulan ?>">
        </div>

        <div class="col-md-1">
          <label class="form-label small fw-semibold mb-1">Tahun</label>
          <input type="text" class="form-control form-control-sm bg-light" value="<?= (int)$cur_tahun ?>" readonly disabled>
          <input type="hidden" id="opname_tahun" value="<?= (int)$cur_tahun ?>">
        </div>

        <div class="col-md-3">
          <label class="form-label small fw-semibold mb-1">Tanggal Opname</label>
          <input type="date" id="opname_tanggal" class="form-control form-control-sm" value="<?= esc($cur_tanggal) ?>"
                 min="<?= sprintf('%04d-%02d-01', $cur_tahun, $cur_bulan) ?>"
                 max="<?= date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $cur_tahun, $cur_bulan))) ?>"
                 <?= $isApproved ? 'disabled' : '' ?>>
        </div>

        <div class="col-md-9">
          <label class="form-label small fw-semibold mb-1">Keterangan / Alasan Opname</label>
          <input type="text" id="opname_keterangan" class="form-control form-control-sm" placeholder="Contoh: Stock Opname Akhir Bulan Desember 2026"
                 value="<?= $header ? esc($header->keterangan) : '' ?>" <?= $isApproved ? 'disabled' : '' ?>>
        </div>

        <div class="col-md-3 d-flex align-items-end">
          <?php if (!$isApproved) : ?>
            <button type="button" id="btn-load-stock" class="btn btn-sm btn-primary w-100">
              <i class="fa fa-sync me-1"></i> Muat Data Stok
            </button>
          <?php endif; ?>
        </div>
      </div>

      <div class="row g-2 align-items-center mb-2">
        <div class="col-md-5">
          <div class="input-group input-group-sm">
            <span class="input-group-text bg-white"><i class="ti-search"></i></span>
            <input type="text" id="tb-search-opname" class="form-control" placeholder="Cari Kode / Nama Barang atau Nomor Lot...">
          </div>
        </div>
        <div class="col-md-7 d-flex justify-content-md-end align-items-center gap-2 small flex-wrap">
          <?php if (!$isApproved) : ?>
            <button type="button" id="btn-select-all-opname" class="btn btn-xs btn-outline-primary py-0 px-2">Select All</button>
            <button type="button" id="btn-clear-all-opname" class="btn btn-xs btn-outline-secondary py-0 px-2">Clear All</button>
            <span class="ms-1">Terpilih: <strong id="sum-checked-rows" class="text-dark">0</strong></span>
            <span class="text-muted">|</span>
          <?php endif; ?>
          <span class="me-2">Total Baris: <strong id="sum-total-rows">0</strong></span>
          <span>Item Berselisih: <strong id="sum-diff-rows" class="text-primary">0</strong></span>
        </div>
      </div>

      <div class="table-responsive" style="max-height: 62vh; overflow-y: auto;">
        <table class="table table-sm table-bordered table-hover align-middle mb-0" id="tbl-opname-detail" style="table-layout: fixed; width: 100%;">
          <thead class="table-light sticky-top">
            <tr>
              <th class="text-center" style="width:36px;">
                <input type="checkbox" id="chk-all-opname" checked <?= $isApproved ? 'disabled' : '' ?>>
              </th>
              <th class="text-center" style="width:48px;">No</th>
              <th style="width:26%;">Barang</th>
              <th style="width:95px;">Lot</th>
              <th class="text-center" style="width:60px;">Pack</th>
              <th class="text-end" style="width:110px;">Qty Akhir</th>
              <th class="text-end" style="width:135px; white-space:normal; line-height:1.15;">Qty Penyesuaian<br><small class="fw-normal">(Fisik)</small></th>
              <th class="text-end" style="width:110px;">Selisih</th>
              <th>Keterangan</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td colspan="9" class="text-center text-muted py-4">Memuat data persediaan...</td>
            </tr>
          </tbody>
        </table>
      </div>
      <form id="frm-print-worksheet" method="POST" action="/trans/stock-opname/print-worksheet" target="_blank" class="d-none">
        <input type="hidden" name="id_gudang" id="ws_id_gudang">
        <input type="hidden" name="id_jenis_barang" id="ws_id_jenis_barang">
        <input type="hidden" name="bulan" id="ws_bulan">
        <input type="hidden" name="tahun" id="ws_tahun">
        <input type="hidden" name="tanggal" id="ws_tanggal">
        <input type="hidden" name="kode_opname" id="ws_kode_opname">
        <input type="hidden" name="keterangan" id="ws_keterangan">
        <input type="hidden" name="items_json" id="ws_items_json">
      </form>
    </div>
  </div>
</div>
<?= $this->endSection('content'); ?>

<?= $this->section('script'); ?>
<script src="script/app/transaction/stock_opname/form.js?v=<?= time() ?>"></script>
<?= $this->endSection('script'); ?>
