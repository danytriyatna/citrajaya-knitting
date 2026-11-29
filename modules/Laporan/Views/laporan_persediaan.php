<?= $this->extend('template'); ?>
<?= $this->section('modal') ?>
<!-- Modal Rincian Dokumen Booking -->
<div id="modal-detail-booking" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header bg-warning text-dark py-2">
        <h5 class="modal-title font-weight-bold" id="modal-booking-title"><i class="ti-bookmark-alt"></i> Rincian Dokumen Booking</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="modal-booking-loading" class="text-center py-4">
          <div class="spinner-border text-warning" role="status">
            <span class="visually-hidden">Memuat data...</span>
          </div>
          <p class="mt-2 text-muted">Mengambil data transaksi booking...</p>
        </div>
        <div id="modal-booking-content" style="display:none;">
          <div class="alert alert-light border mb-3 py-2">
            <div id="modal-booking-info-barang" class="font-weight-bold fs-5 text-dark"></div>
            <div id="modal-booking-info-meta" class="text-muted mt-1 small"></div>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-bordered table-striped table-hover mb-0" id="tbl-booking-details">
              <thead class="table-light">
                <tr class="text-center align-middle">
                  <th width="5%">No</th>
                  <th width="20%">No. Transaksi</th>
                  <th width="15%">Tanggal</th>
                  <th width="15%">Jenis Transaksi</th>
                  <th width="20%">Gudang / Tujuan</th>
                  <th width="12%" class="text-end">Qty (kg)</th>
                  <th width="13%">Pembuat</th>
                </tr>
              </thead>
              <tbody id="tbl-booking-body"></tbody>
              <tfoot class="table-light font-weight-bold">
                <tr>
                  <td colspan="5" class="text-end">Total Booked:</td>
                  <td id="tbl-booking-total" class="text-end text-warning font-weight-bold"></td>
                  <td></td>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
      </div>
      <div class="modal-footer py-2">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection('modal') ?>
<?= $this->section('content'); ?>

<div class="container-fluid">

  <div class="row page-titles">
    <div class="col-md-5 align-self-center">
      <h4 class="text-themecolor"><?= $titlehead ?></h4>
    </div>
    <div class="col-md-7 align-self-center text-right">
      <div class="d-flex justify-content-end align-items-center">
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><a href="./">Laporan</a></li>
          <li class="breadcrumb-item active"><?= $titlehead ?></li>
        </ol>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-sm-12">
      <div class="card">
        <div class="card-body">

          <div class="row">
            <div class="col-sm-4">
              <div class="form-group m-b-0">
                <label class="control-label text-left text-md-right" for="filter_penguji">Gudang</label>
                <select id="filter_gudang" name="filter_gudang" class="form-select select2" data-placeholder="-- Pilih Warehouse --" data-user-perusahaan="<?= !empty($user_perusahaan) ? (int)$user_perusahaan : 1 ?>">
                  <option value="">Semua Gudang</option>
                  <?php foreach ($gudang as $item) : ?>
                    <option value="<?= $item->id ?>"><?= $item->nama_gudang ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="form-group m-b-0">
                <label class="control-label text-left text-md-right" for="filter_fitur">Jenis Barang</label>
                <select id="filter_jenis_barang" name="filter_jenis_barang" class="form-select select2" data-placeholder="-- Semua Jenis Barang --">
                  <option value="">Semua Jenis Barang</option>
                  <?php foreach ($jenisBarang as $item) : ?>
                    <option value="<?= $item->id ?>"><?= $item->nama_jenis_barang ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>



          </div>
          <div class="row">
            <div class="col-sm-4">
              <div class="form-group m-b-0">
                <label class="control-label text-left text-md-right" for="filter_penguji">Bulan</label>
                <select id="filter_bulan" name="filter_bulan" class="form-select select2" data-placeholder="-- Pilih Bulan --">
                  <option value="">Semua Bulan</option>
                  <?php foreach ($bulan as $item) : ?>
                    <option value="<?= $item->id ?>"><?= $item->bulan ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="form-group m-b-0">
                <label class="control-label text-left text-md-right" for="filter_penguji">Tahun</label>
                <select id="filter_tahun" name="filter_tahun" class="form-select select2" data-placeholder="-- Pilih Tahun --">
                  <option value="">Semua Tahun</option>
                  <?php foreach ($tahun as $item) : ?>
                    <option value="<?= $item->tahun ?>"><?= $item->tahun ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="col-sm-2 align-self-end">
              <button class="btn btn-primary" id="btn-tampilkan" type="button"><i class="fa fa-filter"></i>&nbsp;</button>
              <button type="button" id="btn-reset" class="btn btn-secondary m-s-5" title="Reset Filter"><i class="fa fa-history"></i>&nbsp;</button>
            </div>
          </div>
          <br>

          <div class="row d-flex justify-content-between align-items-center">
              <div class="col-sm-6 text-right">
                  <button id="exportExcel" class="btn btn-success open_form" type="button"><i class="fa fa-file-excel"></i> Export to XLSX</button>
                  <a class="btn btn-info m-l-5 updateData" id="updateData">Update Data</a>
              </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-lg-12">
      <div class="card">
        <div class="card-body">
          <div class="row d-flex justify-content-end align-items-center">
                <div class="col-sm-3">
                    <div class="input-group">
                        <span class="input-group-text bg-white" id="basic-addon11" style="border-right-width: 0px;">
                            <i class="ti-search"></i>
                        </span>
                        <input type="text" id="tb-search" class="form-control p-s-0" placeholder="Pencarian" style="border-left-width: 0px;">
                    </div>
                </div>
            </div>

          <div class="form-group row">
            <div class="col-sm-3 offset-sm-9">

            </div>
          </div>
          <!--<div id="dt-list" tabulator-movableRows="true" class="table-responsive table-striped"></div> -->
          <br>
          <div class="col-sm-12">
            <div id="dt-list" class="table-responsive table-striped"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection('content'); ?>
<?= $this->section('script'); ?>
<script src="script/app/laporan/persediaan.js?v=<?= time() ?>"></script>
<?= $this->endSection('script'); ?>