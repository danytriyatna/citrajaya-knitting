<?= $this->extend('template'); ?>

<?= $this->section('content'); ?>
<div class="container-fluid">
  <div class="row page-titles">
    <div class="col-md-5 align-self-center">
      <h4 class="text-themecolor"><?= $titlehead ?></h4>
    </div>
    <div class="col-md-7 align-self-center text-right">
      <div class="d-flex justify-content-end align-items-center">
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><?= $name_app ?></li>
          <li class="breadcrumb-item">Pembelian</li>
          <li class="breadcrumb-item active"><?= $titlehead ?></li>
        </ol>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-body">
      <div class="row mb-3 align-items-center">
        <div class="col-md-6">
          <a href="/purchasing/purchase-return/form" class="btn btn-sm btn-success">
            <i class="fa fa-plus me-1"></i> Tambah Retur Pembelian
          </a>
        </div>
        <div class="col-md-6">
          <div class="input-group input-group-sm">
            <span class="input-group-text bg-white"><i class="ti-search"></i></span>
            <input type="text" id="tb-search" class="form-control" placeholder="Cari No. Retur / No. Receive / No. PO / Vendor...">
          </div>
        </div>
      </div>

      <div id="dt-list" class="table-responsive"></div>
    </div>
  </div>
</div>
<?= $this->endSection('content'); ?>

<?= $this->section('script'); ?>
<script src="script/app/purchasing/purchase_return/index.js?v=<?= time() ?>"></script>
<?= $this->endSection('script'); ?>
