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
          <li class="breadcrumb-item">Persediaan &amp; Produksi</li>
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
            <div class="col-sm-4">
              <a href="/trans/stock-opname/add" class="btn btn-success"><i class="fa fa-plus"></i> Tambah Stock Opname</a>
            </div>
            <div class="col-sm-4 offset-md-4">
              <div class="input-group mb-3">
                <span class="input-group-text bg-white" style="border-right-width: 0px;"><i class="ti-search"></i></span>
                <input type="text" id="tb-search" class="form-control p-s-0" placeholder="Cari No. Opname / Gudang..." style="border-left-width: 0px;">
              </div>
            </div>
          </div>
          <hr>
          <div class="table-responsive">
            <div class="table-striped" id="dt-list"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection('content'); ?>

<?= $this->section('script'); ?>
<script src="script/app/transaction/stock_opname/index.js"></script>
<?= $this->endSection('script'); ?>
