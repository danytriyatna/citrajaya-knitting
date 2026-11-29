<?= $this->extend('template'); ?>

<?= $this->section('modal') ?>
<div id="modal-detail-item" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">

      <!-- Header -->
      <div class="modal-header">
        <h5 class="modal-title">Form Detail Item</h5>
        <button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <!-- Hidden Fields -->
      <input type="hidden" id="idDetail"  name="idDetail">
      <input type="hidden" id="edit"      name="edit">
      <input type="hidden" id="idBarang"  name="idBarang">
      <input type="hidden" id="kodeBarang" name="kodeBarang">
      <input type="hidden" id="qty_po"    name="qty_po">

      <!-- Body -->
      <div class="modal-body">

        <!-- Item -->
        <div class="form-group row mb-3">
          <label class="control-label text-start text-md-end col-md-2 col-form-label" for="namaBarang">Item</label>
          <div class="col-md-9">
            <div class="input-group">
              <input type="text" id="namaBarang" name="namaBarang"
                class="form-control" placeholder="Pilih Barang" readonly required>
              <span id="spanBarang" class="input-group-text bg-white" style="cursor:pointer;">
                <i class="ti-search"></i>
              </span>
            </div>
          </div>
        </div>

        <!-- Unit -->
        <div class="form-group row mb-3">
          <label class="control-label text-start text-md-end col-md-2 col-form-label" for="unit">Unit</label>
          <div class="col-md-9">
            <input type="text" id="unit" name="unit"
              class="form-control" placeholder="Terisi otomatis oleh sistem" readonly>
          </div>
        </div>

        <!-- Qty Receive -->
        <div class="form-group row mb-3">
          <label class="control-label text-start text-md-end col-md-2 col-form-label" for="qty_item">Qty Receive</label>
          <div class="col-md-9">
            <div class="input-group">
              <input type="number" id="qty_item" name="qty_item" min="0" step="any"
                class="form-control" placeholder="Ketikkan qty item atau klik Timbangan">
              <button class="btn btn-primary" type="button" id="btn-read-scale" title="Ambil Berat dari Timbangan Serial (COM Port)">
                <i class="fa fa-balance-scale"></i> ⚖️ Timbangan
              </button>
            </div>
            <small class="text-muted d-block mt-1" id="scale-status-text">Mendukung Timbangan Digital Serial COM Port (Chrome / Edge)</small>
          </div>
        </div>

        <!-- Price -->
        <div class="form-group row mb-3">
          <label class="control-label text-start text-md-end col-md-2 col-form-label" for="price">Price</label>
          <div class="col-md-9">
            <input type="text" id="price" name="price"
              class="form-control" placeholder="Ketikkan Price">
          </div>
        </div>

        <!-- Lot No. -->
        <div class="form-group row mb-3">
          <label class="control-label text-start text-md-end col-md-2 col-form-label" for="lot_no">Lot No.</label>
          <div class="col-md-9">
            <input type="text" id="lot_no" name="lot_no"
              class="form-control" placeholder="Ketikkan lot no.">
          </div>
        </div>

        <!-- Pack ID -->
        <div class="form-group row mb-3">
          <label class="control-label text-start text-md-end col-md-2 col-form-label" for="pack_id">Pack</label>
          <div class="col-md-9">
            <select id="pack_id" name="pack_id" class="form-select select2" data-placeholder="-- Pilih Pack --">
              <option value="" selected disabled>-- Pilih Pack --</option>
              <?php foreach ($pack as $row): ?>
                <option value="<?= $row->id ?>"><?= $row->pack_name ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

      </div><!-- /modal-body -->

      <!-- Footer -->
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
        <button type="button" class="btn btn-success" id="btn-simpan-det">Simpan</button>
      </div>

    </div>
  </div>
</div>
<div id="modal-po" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">List Purchase Order</h5>
        <button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="col-md-12 mb-3">
            <div class="col-md-4" style="float: right; position: relative; right: 15px;">
              <div class="homeSearch w-100" style="width: 100%; margin-left: 5%; margin-top: 0;">
                <input type="text" id="tb-search2" class="form-control" placeholder="Pencarian . . .">
              </div>
            </div>
          </div>
        </div>
        <div class="row">
          <div id="dt-list" class="table-responsive table-striped"></div>
        </div>
      </div>

    </div>
  </div>
</div>
<div id="modal-barang" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">List Barang</h5>
        <button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="col-md-12 mb-3">
            <div class="col-md-4" style="float: right; position: relative; right: 15px;">
              <div class="homeSearch w-100" style="width: 100%; margin-left: 5%; margin-top: 0;">
                <input type="text" id="tb-search-barang" class="form-control" placeholder="Pencarian . . .">
              </div>
            </div>
          </div>
        </div>
        <div class="row">
          <div id="dt-list-barang" class="table-responsive table-striped"></div>
        </div>
      </div>

    </div>
  </div>
</div>
<div id="modal-konsumen" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">List Konsumen</h5>
        <button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="col-md-12 mb-3">
            <div class="col-md-4" style="float: right; position: relative; right: 15px;">
              <div class="homeSearch w-100" style="width: 100%; margin-left: 5%; margin-top: 0;">
                <input type="text" id="tb-search3" class="form-control" placeholder="Pencarian . . .">
              </div>
            </div>
          </div>
        </div>
        <div class="row">
          <div id="dt-list-konsumen" class="table-responsive table-striped"></div>
        </div>
      </div>

    </div>
  </div>
</div>
<div id="modal-so" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">List Data Sales Order / Sample</h5>
        <button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="col-md-12 mb-3">
            <div class="col-md-4" style="float: right; position: relative; right: 15px;">
              <div class="homeSearch w-100" style="width: 100%; margin-left: 5%; margin-top: 0;">
                <input type="text" id="tb-search-so" class="form-control" placeholder="Pencarian . . .">
              </div>
            </div>
          </div>
        </div>
        <div class="row">
          <div id="dt-list-sample" class="table-responsive table-striped"></div>
        </div>
      </div>

    </div>
  </div>
</div>


<div id="modal-ref-po" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">List Purchase Order</h5>
        <button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="col-md-12 mb-3">
            <div class="col-md-4" style="float: right; position: relative; right: 15px;">
              <div class="homeSearch w-100" style="width: 100%; margin-left: 5%; margin-top: 0;">
                <input type="text" id="tb-search-po" class="form-control" placeholder="Pencarian . . .">
              </div>
            </div>
          </div>
        </div>
        <div class="row">
          <div id="dt-list-refpo" class="table-responsive table-striped"></div>
        </div>
      </div>

    </div>
  </div>
</div>
<?= $this->endSection('modal') ?>

<?= $this->section('content'); ?>

<div class="container-fluid">

  <div class="row page-titles">
    <div class="col-md-5 align-self-center">
      <h4 class="text-themecolor"><?= $titlehead ?>
      <?php if (isset($resData->status) && (int)$resData->status === 2) : ?>
        <span class="badge bg-danger fs-6 ms-2"><i class="fa fa-ban me-1"></i> CANCELED</span>
      <?php endif; ?>
    </h4>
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

  <div class="row">
    <div class="col-lg-12">
      <div class="card">
        <div class="card-body">
          <div class="row">
            <div class="col-sm-7">
              <div class="row">
                <div class="col-sm-6">
                  <div class="form-group row">
                    <label class="control-label text-start text-md-end col-md-3 col-form-label" for="kode_transaksi">Transaction No.</label>
                    <div class="col-md-9">
                      <input type="hidden" id="status" name="status" value="<?= isset($resData->status) && $resData->status !== null ? $resData->status : 0 ?>" class="form-control" required>
                      <input type="hidden" id="data-details" value='<?= !empty($detail) ? $detail : null; ?>'>
                      <input type="hidden" id="data-so" value='<?= !empty($dataSO) ? $dataSO : null; ?>'>
                      <input type="hidden" id="role_id" value="<?=  !empty($role_id) ? $role_id : null ?>">
                      <input type="hidden" id="id_header" name="id_header" value="<?= !empty($id) ? $id : null ?>" class="form-control" required>
                      <input type="text" id="kode_transaksi" name="kode_transaksi" class="form-control" placeholder="Diisi otomatis oleh sistem" value="<?= !empty($resData->kode_transaksi) ? $resData->kode_transaksi : null ?>" readonly>
                    </div>
                  </div>
                </div>
                <div class="col-sm-6">
                  <div class="form-group row">
                    <label class="control-label text-start text-md-end col-md-4 col-form-label" for="tanggal">Date</label>
                    <div class="col-md-8">
                      <input type="text" id="tanggal" name="tanggal" class="form-control datepicker" placeholder="Pilih tanggal" value="<?= !empty($resData->tanggal) ? $resData->tanggal : date("d F Y", now()) ?>">
                    </div>
                  </div>
                </div>
                <div class="col-sm-6">
                  <div class="form-group row">
                    <label class="control-label text-start text-md-end col-md-3 col-form-label" for="select_kategori">Tipe<span class="text-danger">*</span></label>
                    <div class="col-md-9">
                      <select id="select_kategori" name="select_kategori" class="form-select select2" value="" data-placeholder="-- Pilih Tipe --" required>

                        <?php foreach ($kategori as $item) : ?>
                          <?php if (!empty($resData->id_kategori) && $resData->id_kategori == $item['id']) { ?>
                            <option selected value="<?= $item['id'] ?>"><?= $item['kategori'] ?></option>
                          <?php } else { ?>
                            <?php if ($item['id'] != 1) : ?>
                              <option value="<?= $item['id'] ?>"><?= $item['kategori'] ?></option>
                            <?php endif; ?>
                          <?php } ?>
                        <?php endforeach; ?>
                      </select>
                      <div class="invalid-feedback">
                        Kategori tidak valid
                      </div>
                    </div>
                  </div>
                </div>
                <div class="col-sm-6">
                  <div class="form-group row">
                    <label class="control-label text-start text-md-end col-md-3 col-form-label" for="nama">No. Transfer</label>
                    <div class="col-md-9">
                      <div class="input-group">
                        <input type="hidden" name="id_ref_transfer" id="id_ref_transfer">
                        <input type="text" id="no_ref_transfer" name="no_ref_transfer" class="form-control" placeholder="Pilih referensi No. Transaksi" value="<?= !empty($resData) ? $resData->no_ref_trf : "" ?>">
                        <span class="input-group-text bg-white" id="ic_ref_transfer"><i class="ti-search"></i></span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-sm-6">
                  <div class="form-group row">
                    <label class="control-label text-start text-md-end col-md-3 col-form-label" for="select_warehouse">Warehouse</label>
                    <div class="col-md-9">
                      <select id="select_warehouse" name="select_warehouse" class="form-select select2" data-placeholder="-- Pilih Warehouse --">
                        <?php foreach ($gudang as $item) : ?>
                          <?php if (!empty($resData->id_gudang) && $resData->id_gudang == $item->id) { ?>
                            <option selected value="<?= $item->id ?>" data-perusahaan="<?= $item->id_perusahaan ?? '' ?>"><?= $item->nama_gudang ?></option>
                          <?php } else { ?>
                            <option value="<?= $item->id ?>" data-perusahaan="<?= $item->id_perusahaan ?? '' ?>"><?= $item->nama_gudang ?></option>
                          <?php } ?>

                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>
                </div>
                <div class="col-sm-6">
                  <div class="form-group row">
                    <label class="control-label text-start text-md-end col-md-3 col-form-label" for="select_perusahaan">Perusahaan</label>
                    <div class="col-md-9">
                      <select id="select_perusahaan" name="select_perusahaan" class="form-select select2" data-placeholder="-- Pilih Perusahaan --">
                        <?php if ($superadmin == true) : ?>
                            <option value="" selected disabled>-- Pilih Perusahaan --</option>
                        <?php endif; ?>
                        <?php foreach ($perusahaan as $item) : ?>
                          <?php if (!empty($resData->id_perusahaan) && $resData->id_perusahaan == $item->id) { ?>
                            <option selected value="<?= $item->id ?>"><?= $item->nama_perusahaan ?></option>
                          <?php } else { ?>
                            <option value="<?= $item->id ?>"><?= $item->nama_perusahaan ?></option>
                          <?php } ?>
                          
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>
                </div>
                <div class="col-sm-6">
                  <div class="form-group row d-none" id="divNamaKonsumen">
                    <label id="labelNama" class="control-label text-start text-md-end col-md-3 col-form-label" for="nama">Buyer<span class="text-danger">*</span></label>
                    <div class="col-md-9">
                      <div class="input-group">
                        <input type="hidden" id="id_buyer" name="id_buyer" value="<?= !empty($resData->id_buyer) ? $resData->id_buyer : null ?>" class="form-control" required>
                        <input type="text" id="nama_konsumen" name="nama_konsumen" class="form-control" placeholder="Pilih Buyer" value="<?= !empty($resData->nama) ? $resData->nama : null ?>" required>
                        <span id="spanKonsumen" class="input-group-text bg-white" id="basic-addon11"><i class="ti-search"></i></span>
                      </div>

                      <div class="invalid-feedback">
                        Buyer tidak valid
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-sm-5">
              <div class="form-group row">
                <label class="control-label text-start text-md-end col-md-2 col-form-label" for="trans_desc">Desc</label>
                <div class="col-md-10">
                  <textarea rows="3" id="trans_desc" name="trans_desc" class="form-control" placeholder="Ketikkan uraian deskripsi"><?= !empty($resData->keterangan) ? $resData->keterangan : null ?></textarea>
                </div>
              </div>

            </div>
          </div>
          <hr>

          <div class="row div_produksi">
            <div class="col-sm-7">
              <div class="row">
                  <div class="col-sm-6">
                      <div class="form-group row">
                        <label class="control-label text-start text-md-end col-md-3 col-form-label" for="select_proses">Proses</label>
                        <div class="col-md-9">
                          <!-- <input type="text" id="proses" name="proses" class="form-control" placeholder="Terisi otomatis oleh sistem" value="<?= !empty($resData)? $resData->proses : '' ?>" readonly> -->
                          <!-- <input type="hidden" id="id_proses" name="id_proses" class="form-control" placeholder="Terisi otomatis oleh sistem" value="<?= !empty($resData)? $resData->id_proses : '' ?>" readonly> -->
                          <select id="select_proses" name="id_proses" class="form-select select2" data-selected="<?= !empty($resData->id_proses) ? $resData->id_proses : '' ?>" data-placeholder="-- Pilih Proses --" <?= !empty($resData->no_ref_trf) ? 'disabled' : '' ?>>

                            <?php foreach ($proses as $item) : ?>
                              <?php $isRajut = !empty($item->is_rajut) ? 1 : 0; ?>
                              <?php if (!empty($resData->id_proses) && $resData->id_proses == $item->id) { ?>
                                <option selected value="<?= $item->id ?>" data-is-rajut="<?= $isRajut ?>"><?= $item->nama ?></option>
                              <?php } else { ?>
                                <option value="<?= $item->id ?>" data-is-rajut="<?= $isRajut ?>"><?= $item->nama ?></option>
                              <?php } ?>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                  </div>
                  <div class="col-sm-6">
                      <div class="form-group row">
                        <label class="control-label text-start text-md-end col-md-3 col-form-label" for="select_operator">CMT</label>
                        <div class="col-md-9">
                          <!-- <input type="text" id="nama_operator" name="nama_operator" class="form-control" placeholder="Terisi otomatis oleh sistem" value="<?= !empty($resData)? $resData->nama_operator : '' ?>" readonly> -->
                          <!-- <input type="hidden" id="id_cmt" name="id_cmt" class="form-control" placeholder="Terisi otomatis oleh sistem" value="<?= !empty($resData)? $resData->id_cmt : '' ?>" readonly> -->
                          <select id="select_operator" name="id_cmt" class="form-select select2" data-selected="<?= !empty($resData->id_cmt) ? $resData->id_cmt : '' ?>" data-placeholder="-- Pilih CMT --" <?= !empty($resData->no_ref_trf) ? 'disabled' : '' ?>>

                            <?php foreach ($data_cmt as $item) : ?>
                              <?php if (!empty($resData->id_cmt) && $resData->id_cmt == $item->id) { ?>
                                <option selected value="<?= $item->id ?>"><?= $item->nama_operator ?></option>
                              <?php } else { ?>
                                <option value="<?= $item->id ?>"><?= $item->nama_operator ?></option>
                              <?php } ?>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                  </div>

                 
              </div>
              <div class="row">
                 <div class="col-sm-6">
                      <div class="form-group row">
                        <label class="control-label text-start text-md-end col-md-3 col-form-label" for="nomor_mesin">Nomor Mesin</label>
                        <div class="col-md-9">
                          <input type="text" id="nomor_mesin" name="nomor_mesin" class="form-control" placeholder="Nomor Mesin" value="<?= !empty($resData)? $resData->nomor_mesin: '' ?>" >
                        </div>
                      </div>
                  </div>
                  <div class="col-sm-6">
                      <div class="form-group row">
                        <label class="control-label text-start text-md-end col-md-3 col-form-label" for="nilai_mesin">Nilai Mesin</label>
                        <div class="col-md-9">
                          <input type="number" id="nilai_mesin" name="nilai_mesin" class="form-control" placeholder="Nilai Lain-Lain" value="<?= !empty($resData)? $resData->nilai_mesin: 0 ?>" >
                        </div>
                      </div>
                  </div>
              </div>
            </div>
            <div class="col-sm-5">
                  <div class="col-sm-12">
                      <div class="form-group row">
                        <label class="control-label text-start text-md-end col-md-3 col-form-label" for="jam_mesin">Jam Mesin</label>
                        <div class="col-md-9">
                          <input type="number" id="jam_mesin" name="jam_mesin" class="form-control" placeholder="Jam Mesin" value="<?= !empty($resData)? $resData->jam_mesin: 0 ?>" >
                        </div>
                      </div>
                  </div>
                  <!-- <div class="col-sm-12">
                      <div class="form-group row">
                        <div class="col-md-9">
                          <button class="btn btn-primary btn-sm" type="button" id="btn-ref-po" >Tambah Detail Produksi <i class="fa fa-plus"></i></button>
                        </div>
                      </div>
                  </div> -->
            </div>

            <hr>
          </div>

         <div class="div_detail">
          <div class="row">
              <div class="col-sm-12">
                <div id="dt-list-so" class="table-responsive table-striped"></div>
              </div>
            </div>

            <hr>
         </div>
         
          <div class="div_produksi">

            <div class="col-md-12 mb-2">
              <div class="input-group my-2">
                <span class="input-group-text" id="basic-addon1"><i class="fa fa-qrcode"></i></span>
                <input type="text" class="form-control bg-info bg-opacity-25" placeholder="Scan Barcode Barang Jadi" aria-label="Scan" aria-describedby="basic-addon1" id="text_barcode" data-can-manual="<?= !empty($role_id) && ($role_id == 1 || $role_id == 2) ? '1' : '0' ?>" autocomplete="off">
                <button <?=  !empty($role_id) && ($role_id == 1 || $role_id == 2) ? null : 'hidden' ?> type="button" class="btn btn-info text-white" id="btn-ref-po" title="Tambah Detail Manual (Superadmin / Admin Aplikasi)"><i class="fa fa-plus"></i></button> 
                <button type="button" class="btn btn-primary" id="btn-read-scale-prod" title="Ambil Berat dari Timbangan Serial (COM Port)">
                  <i class="fa fa-balance-scale"></i> ⚖️ Timbangan
                </button>
              </div>
              <small class="text-muted d-block ms-1" id="scale-status-text-prod">Ambil nilai Kg dari Timbangan Yaohua YH-T3 untuk kolom Berat (Kg) baris yang dipilih / terakhir</small>
            </div>

            <div class="row">
              <div class="col-sm-12">
                <div id="dt-list-so-produksi" class="table-responsive table-striped"></div>
              </div>
            </div>

            <hr>
          </div>

          <div class="div_details">
            <div class="col-sm-3 mb-2">
              <button type="button" class="btn btn-sm btn-primary" id="btn-add"> <i class="fa fa-plus"></i></button>
            </div>
            <div class="row">
              <div id="dt-list-detail" class="table-responsive table-striped"></div>
            </div>
            <br>
          </div>
          <div class="row">
            <div class="col-sm-12">
              
              <div class="row">
                <div class="col-sm-10">
                  <a href="trans/incoming-goods" class="btn btn-default m-e-5">
                    <span class="fa fa-arrow-left"></span> Kembali
                  </a>
                  <button class='btn btn-success' id="btn-simpan">
                    <span class="fa fa-save"></span> Simpan
                  </button>

                  <button type="button" class="m-s-5 btn btn-info" id="btn-approve"> <i class="fa fa-paper-plane"></i> Approval</button>
                  <button <?= !empty($role_id) && ($role_id == 1 || $role_id == 2 || $role_id == 4 || $role_id == 5) ? null : 'hidden' ?> type="button" class="m-s-5 btn btn-danger" id="btn-cancel-approve"> <i class="fa fa-undo"></i> Batalkan Approve</button>
                  <button type="button" class="m-s-5 btn btn-outline-danger" id="btn-cancel-draft"><i class="fa fa-ban"></i> Cancel Transaksi</button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection('content'); ?>
<?= $this->section('script'); ?>
<script src="<?= base_url('script/app/transaction/barang_masuk/form.js?v=' . time()); ?>"></script>
<?= $this->endSection('script'); ?>