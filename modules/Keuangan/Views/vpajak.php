<?= $this->extend('template'); ?>
<?= $this->section('content'); ?>
<style>
  .tax-card {
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    background: #ffffff;
    box-shadow: none;
  }
  .tax-kpi {
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    padding: 14px 16px;
    background: #f8fafc;
  }
  .tax-kpi-label {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #64748b;
    font-weight: 600;
    margin-bottom: 4px;
  }
  .tax-kpi-value {
    font-size: 18px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
  }
  .badge-nonpkp {
    background-color: #e2e8f0;
    color: #334155;
    font-weight: 600;
  }
  .badge-pkp {
    background-color: #dcfce7;
    color: #166534;
    font-weight: 600;
  }
</style>

<div class="row">
  <div class="col-12">
    <div class="card tax-card mb-3">
      <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold">Pengaturan Pajak per Perusahaan</h5>
        <span class="text-muted small">Default awal: Non-PKP (dapat diubah kapan saja)</span>
      </div>
      <div class="card-body">
        <div class="row g-2 mb-3 d-none" id="pph-badan-box">
          <div class="col-12">
            <div class="border rounded p-3 bg-light">
              <div class="fw-bold small mb-2 text-uppercase text-secondary">Simulasi Hitung Otomatis PPh Badan (Pasal 31E)</div>
              <div class="row g-2 small">
                <div class="col-md-3">Pembelian (PO): <strong id="pb-pembelian">Rp 0</strong></div>
                <div class="col-md-3">Beban Operasional: <strong id="pb-beban">Rp 0</strong></div>
                <div class="col-md-3">Laba Bersih Estimasi: <strong id="pb-laba">Rp 0</strong></div>
                <div class="col-md-3">Cicilan PPh 25 / Bln: <strong id="pb-pph25">Rp 0</strong></div>
                <div class="col-md-6">Porsi Laba Kena 11% (Fasilitas 4,8M): <strong id="pb-laba11">Rp 0</strong> → Pajak: <strong id="pb-pajak11">Rp 0</strong></div>
                <div class="col-md-6">Porsi Laba Kena 22% (Non-Fasilitas): <strong id="pb-laba22">Rp 0</strong> → Pajak: <strong id="pb-pajak22">Rp 0</strong></div>
              </div>
            </div>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-bordered table-sm align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th style="width: 20%;">Perusahaan</th>
                <th style="width: 18%;">NPWP</th>
                <th style="width: 14%;">Status PKP</th>
                <th style="width: 10%;">Tarif PPN (%)</th>
                <th style="width: 20%;">Skema PPh</th>
                <th style="width: 10%;">Tarif PPh (%)</th>
                <th style="width: 8%;" class="text-center">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($companies as $c) : ?>
                <tr data-company-id="<?= (int)$c->id; ?>">
                  <td>
                    <div class="fw-bold"><?= esc($c->nama_resmi ?: $c->nama_perusahaan); ?></div>
                    <small class="text-muted">Kode: P<?= (int)$c->id; ?></small>
                  </td>
                  <td>
                    <input type="text" class="form-control form-control-sm inp-npwp" value="<?= esc($c->npwp ?? ''); ?>" placeholder="00.000.000.0-000.000">
                  </td>
                  <td>
                    <select class="form-select form-select-sm inp-is-pkp">
                      <option value="0" <?= ((int)($c->is_pkp ?? 0) === 0) ? 'selected' : ''; ?>>Non-PKP</option>
                      <option value="1" <?= ((int)($c->is_pkp ?? 0) === 1) ? 'selected' : ''; ?>>PKP</option>
                    </select>
                  </td>
                  <td>
                    <input type="number" step="0.01" class="form-control form-control-sm text-end inp-ppn-tarif" value="<?= number_format((float)($c->ppn_tarif ?? 11), 2, '.', ''); ?>">
                  </td>
                  <td>
                    <select class="form-select form-select-sm inp-skema-pph">
                      <option value="NON_PAJAK" <?= (($c->skema_pph ?? 'NON_PAJAK') === 'NON_PAJAK') ? 'selected' : ''; ?>>Tidak Aktif</option>
                      <option value="PPH_FINAL_05" <?= (($c->skema_pph ?? '') === 'PPH_FINAL_05') ? 'selected' : ''; ?>>PPh Final UMKM (0,5%)</option>
                      <option value="PPH_BADAN" <?= (($c->skema_pph ?? '') === 'PPH_BADAN') ? 'selected' : ''; ?>>PPh Badan (Laba Rugi)</option>
                    </select>
                  </td>
                  <td>
                    <input type="number" step="0.01" class="form-control form-control-sm text-end inp-pph-tarif" value="<?= number_format((float)($c->pph_tarif ?? 0.5), 2, '.', ''); ?>">
                  </td>
                  <td class="text-center">
                    <button type="button" class="btn btn-sm btn-primary btn-save-setting">Simpan</button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-12">
    <div class="card tax-card">
      <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold">Generate Laporan Pajak</h5>
        <div id="badge-status-perusahaan"></div>
      </div>
      <div class="card-body">
        <div class="row g-2 align-items-end mb-3">
          <div class="col-md-4">
            <label class="form-label fw-semibold small mb-1">Perusahaan</label>
            <select id="filter_perusahaan" class="form-select form-select-sm">
              <?php foreach ($companies as $c) : ?>
                <option value="<?= (int)$c->id; ?>">P<?= (int)$c->id; ?> - <?= esc($c->nama_resmi ?: $c->nama_perusahaan); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label fw-semibold small mb-1">Tahun</label>
            <select id="filter_tahun" class="form-select form-select-sm">
              <?php foreach ($tahun_list as $th) : ?>
                <option value="<?= $th; ?>" <?= ($th == (int)date('Y')) ? 'selected' : ''; ?>><?= $th; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label fw-semibold small mb-1">Bulan</label>
            <select id="filter_bulan" class="form-select form-select-sm">
              <?php foreach ($bulan_list as $k => $v) : ?>
                <option value="<?= $k; ?>"><?= $v; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3 d-flex gap-2">
            <button type="button" id="btn-generate-pajak" class="btn btn-sm btn-primary flex-fill">
              <i class="fa fa-sync me-1"></i> Generate
            </button>
            <button type="button" id="btn-export-pajak" class="btn btn-sm btn-success">
              <i class="fa fa-file-excel me-1"></i> Export Excel
            </button>
          </div>
        </div>

        <div class="row g-2 mb-3" id="summary-box">
          <div class="col-md-3">
            <div class="tax-kpi">
              <div class="tax-kpi-label">Jumlah Invoice (Approved)</div>
              <p class="tax-kpi-value" id="sum-jml">0</p>
            </div>
          </div>
          <div class="col-md-3">
            <div class="tax-kpi">
              <div class="tax-kpi-label">Total Omzet / DPP</div>
              <p class="tax-kpi-value" id="sum-omzet">Rp 0</p>
            </div>
          </div>
          <div class="col-md-3">
            <div class="tax-kpi">
              <div class="tax-kpi-label">PPN Keluaran</div>
              <p class="tax-kpi-value" id="sum-ppn">Rp 0</p>
            </div>
          </div>
          <div class="col-md-3">
            <div class="tax-kpi">
              <div class="tax-kpi-label">Estimasi PPh</div>
              <p class="tax-kpi-value" id="sum-pph">Rp 0</p>
            </div>
          </div>
        </div>

        <div class="row g-2 mb-3 d-none" id="pph-badan-box">
          <div class="col-12">
            <div class="border rounded p-3 bg-light">
              <div class="fw-bold small mb-2 text-uppercase text-secondary">Simulasi Hitung Otomatis PPh Badan (Pasal 31E)</div>
              <div class="row g-2 small">
                <div class="col-md-3">Pembelian (PO): <strong id="pb-pembelian">Rp 0</strong></div>
                <div class="col-md-3">Beban Operasional: <strong id="pb-beban">Rp 0</strong></div>
                <div class="col-md-3">Laba Bersih Estimasi: <strong id="pb-laba">Rp 0</strong></div>
                <div class="col-md-3">Cicilan PPh 25 / Bln: <strong id="pb-pph25">Rp 0</strong></div>
                <div class="col-md-6">Porsi Laba Kena 11% (Fasilitas 4,8M): <strong id="pb-laba11">Rp 0</strong> → Pajak: <strong id="pb-pajak11">Rp 0</strong></div>
                <div class="col-md-6">Porsi Laba Kena 22% (Non-Fasilitas): <strong id="pb-laba22">Rp 0</strong> → Pajak: <strong id="pb-pajak22">Rp 0</strong></div>
              </div>
            </div>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-bordered table-sm table-hover mb-0" id="tbl-pajak-preview">
            <thead class="table-light">
              <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 11%;">Tanggal</th>
                <th style="width: 14%;">No. Invoice</th>
                <th>Buyer</th>
                <th style="width: 16%;">NPWP Buyer</th>
                <th style="width: 14%;" class="text-end">Omzet / DPP</th>
                <th style="width: 12%;" class="text-end">PPN Keluaran</th>
                <th style="width: 12%;" class="text-end">Estimasi PPh</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td colspan="8" class="text-center text-muted py-3">Klik tombol <b>Generate</b> untuk menampilkan laporan pajak berdasarkan settingan perusahaan.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->section('script'); ?>
<script>
$(function () {
  const fmtRp = (val) => {
    const n = parseFloat(val) || 0;
    return 'Rp ' + n.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  };

  $(document).on('change', '.inp-skema-pph', function () {
    const tr = $(this).closest('tr');
    const val = $(this).val();
    const inpTarif = tr.find('.inp-pph-tarif');
    if (val === 'PPH_FINAL_05') inpTarif.val('0.50');
    else if (val === 'PPH_BADAN') inpTarif.val('22.00');
    else inpTarif.val('0.00');
  });

  $(document).on('click', '.btn-save-setting', function () {
    const btn = $(this);
    const tr = btn.closest('tr');
    const id = tr.data('company-id');

    btn.prop('disabled', true);
    $.post('<?= base_url('keuangan/pajak/save-setting'); ?>', {
      id: id,
      npwp: tr.find('.inp-npwp').val(),
      is_pkp: tr.find('.inp-is-pkp').val(),
      ppn_tarif: tr.find('.inp-ppn-tarif').val(),
      skema_pph: tr.find('.inp-skema-pph').val(),
      pph_tarif: tr.find('.inp-pph-tarif').val(),
    }, function (res) {
      btn.prop('disabled', false);
      if (res.status) {
        toastr.success(res.message);
        if ($('#filter_perusahaan').val() == id) {
          loadPreview();
        }
      } else {
        toastr.error(res.message || 'Gagal menyimpan pengaturan.');
      }
    }, 'json').fail(function () {
      btn.prop('disabled', false);
      toastr.error('Terjadi kesalahan jaringan.');
    });
  });

  function loadPreview() {
    const idPerusahaan = $('#filter_perusahaan').val();
    const tahun = $('#filter_tahun').val();
    const bulan = $('#filter_bulan').val();

    $.post('<?= base_url('keuangan/pajak/preview'); ?>', {
      id_perusahaan: idPerusahaan,
      tahun: tahun,
      bulan: bulan,
    }, function (res) {
      if (!res.status || !res.data) {
        toastr.error(res.message || 'Gagal memuat data.');
        return;
      }

      const d = res.data;
      const st = d.setting;
      const sm = d.summary;
      const rows = d.rows || [];

      const badgeCls = st.is_pkp ? 'badge-pkp' : 'badge-nonpkp';
      $('#badge-status-perusahaan').html(
        `<span class="badge ${badgeCls} px-2 py-1 me-1">${st.status_pkp_label}</span>` +
        `<span class="badge bg-light text-dark border px-2 py-1">Skema PPh: ${st.skema_pph} (${st.pph_tarif}%)</span>`
      );

      $('#sum-jml').text(sm.jumlah_invoice);
      $('#sum-omzet').text(fmtRp(sm.total_omzet));
      $('#sum-ppn').text(fmtRp(sm.total_ppn_keluaran));
      $('#sum-pph').text(fmtRp(sm.total_pph_estimasi));

      if (st.skema_pph === 'PPH_BADAN' && d.pph_badan_detail) {
        const pb = d.pph_badan_detail;
        $('#pb-pembelian').text(fmtRp(pb.total_pembelian));
        $('#pb-beban').text(fmtRp(pb.total_beban));
        $('#pb-laba').text(fmtRp(pb.laba_bersih));
        $('#pb-pph25').text(fmtRp(pb.angsuran_pph25_bulanan));
        $('#pb-laba11').text(fmtRp(pb.laba_fasilitas_11));
        $('#pb-pajak11').text(fmtRp(pb.pajak_fasilitas_11));
        $('#pb-laba22').text(fmtRp(pb.laba_non_fasilitas_22));
        $('#pb-pajak22').text(fmtRp(pb.pajak_non_fasilitas_22));
        $('#pph-badan-box').removeClass('d-none');
      } else {
        $('#pph-badan-box').addClass('d-none');
      }

      const tbody = $('#tbl-pajak-preview tbody');
      tbody.empty();

      if (rows.length === 0) {
        tbody.append('<tr><td colspan="8" class="text-center text-muted py-3">Tidak ada data invoice Approved pada periode ini.</td></tr>');
        return;
      }

      rows.forEach((r, i) => {
        tbody.append(`
          <tr>
            <td class="text-center">${i + 1}</td>
            <td>${r.tgl_transaksi || '-'}</td>
            <td class="fw-semibold">${r.kode_invoice || '-'}</td>
            <td>${r.nama_buyer || '-'}</td>
            <td>${r.npwp_buyer || '-'}</td>
            <td class="text-end">${fmtRp(r.dpp)}</td>
            <td class="text-end">${fmtRp(r.ppn_estimasi)}</td>
            <td class="text-end">${fmtRp(r.pph_estimasi)}</td>
          </tr>
        `);
      });
    }, 'json');
  }

  $('#btn-generate-pajak').on('click', loadPreview);

  $('#btn-export-pajak').on('click', function () {
    const idPerusahaan = $('#filter_perusahaan').val();
    const tahun = $('#filter_tahun').val();
    const bulan = $('#filter_bulan').val();
    window.open('<?= base_url('keuangan/pajak/export-excel'); ?>/' + idPerusahaan + '/' + tahun + '/' + bulan, '_blank');
  });

  loadPreview();
});
</script>
<?= $this->endSection('script'); ?>
<?= $this->endSection('content'); ?>
