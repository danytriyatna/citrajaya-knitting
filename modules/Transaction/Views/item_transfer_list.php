<?= $this->extend('template'); ?>

<?= $this->section('modal') ?>

<?= $this->endSection('modal') ?>

<?= $this->section('content'); ?>

<div class="container-fluid">

  <div class="row page-titles">
    <div class="col-md-5 align-self-center">
      <h4 class="text-themecolor"><?= $titlehead ?></h4>
    </div>
    <div class="col-md-7 align-self-center text-right">
      <div class="d-flex justify-content-end align-items-center">
        <a href="<?= base_url('trans/item-transfer/panduan') ?>" target="_blank" class="btn btn-sm btn-info text-white shadow-sm me-3">
          <i class="fa fa-book me-1"></i> Panduan Penggunaan
        </a>
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><?= $name_app ?></li>
          <li class="breadcrumb-item">Transaksi</li>
          <li class="breadcrumb-item active"><?= $titlehead ?></li>
        </ol>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-lg-12">
      <div class="card">
        <div class="card-body">
          <div class="row">
            <div class="col-md-12 mb-3">
              <?php if (isset($_SESSION['message'])) { ?>
                <script type="text/javascript">
                  window.setTimeout(function() {
                    $(".alert").alert('close');
                  }, 3000);
                </script>
                <div class="alert alert-success">
                  <?php echo $_SESSION['message']; ?>
                </div>
              <?php } ?>
              <?php if (isset($_SESSION['err'])) { ?>
                <script type="text/javascript">
                  window.setTimeout(function() {
                    $(".alert").alert('close');
                  }, 5000);
                </script>
                <div class="alert alert-error">
                  <strong>Warning! </strong><?php echo $_SESSION['err']; ?>
                </div>
              <?php } ?>
            </div>

            <div class="col-sm-1 mb-3">
              <a href="trans/item-transfer/form" class="btn btn-sm btn-success btn-block" id="btn-add">
                <i class="fa fa-plus"></i> Tambah
              </a>
            </div>

            <div class="col-sm-2 mb-3">
              <select id="filter_perusahaan" name="filter_perusahaan"
                class="form-select select2" data-placeholder="-- Pilih Perusahaan --"
                <?= !empty($lock_perusahaan ?? false) ? 'disabled' : '' ?>>
                <?php if (empty($lock_perusahaan ?? false)) : ?>
                  <option value="all" selected>Semua Perusahaan</option>
                <?php endif; ?>
                <?php foreach ($perusahaan as $item) : ?>
                  <option <?= $user_perusahaan == $item->id ? 'selected' : '' ?>
                    value="<?= $item->id ?>">
                    <?= $item->nama_perusahaan ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-sm-1 mb-3">
              <input type="text" id="from_date" name="from_date" class="form-control datepickerx" placeholder="FROM DATE">
            </div>
            <div class="col-sm-1 mb-3">
              <input type="text" id="to_date" name="to_date" class="form-control datepickerx" placeholder="TO DATE">
            </div>

            <?php $isUserP2 = empty($superadmin) && (int) ($user_perusahaan ?? 1) === 2; ?>
            <div class="col-sm-2 mb-3">
              <select id="export_type" class="form-control">
                <?php if (!$isUserP2) : ?>
                  <option value="1" selected>Type: Monitoring</option>
                  <option value="2">Type: Transaksi</option>
                  <option value="3">Type: Sisa Transfer CMT</option>
                  <option value="4">Type: Penerimaan (Gudang Tujuan)</option>
                <?php else : ?>
                  <option value="2" selected>Type: Transaksi</option>
                  <option value="4">Type: Penerimaan (Gudang Tujuan)</option>
                <?php endif; ?>
              </select>
            </div>

            <div class="col-sm-1 mb-3">
              <button id="btn_excel" class="btn btn-success btn-block" type="button">
                <i class="fa fa-file-excel"></i> Export
              </button>
            </div>

            <div class="col-sm-4 mb-3">
              <div class="input-group">
                <span class="input-group-text bg-white" id="basic-addon11" style="border-right-width: 0px;">
                  <i class="ti-search"></i>
                </span>
                <input type="text" id="tb-search" class="form-control p-s-0" placeholder="Pencarian" style="border-left-width: 0px;">
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-sm-12">
              <div id="dt-list" class="table-responsive table-striped"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection('content'); ?>
<?= $this->section('script'); ?>
<script src="script/app/transaction/transfer/index.js?v=<?= time() ?>"></script>
<?= $this->endSection('script'); ?>
