<?= $this->extend('template'); ?>
<?= $this->section('content'); ?>
<style>
  .tax-card {
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #ffffff;
    box-shadow: none;
  }
  .tax-kpi {
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    padding: 14px 16px;
    background: #f8fafc;
    height: 100%;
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
    font-variant-numeric: tabular-nums;
    margin: 0;
  }
  .tax-panel {
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    background: #ffffff;
    overflow: hidden;
  }
  .tax-panel-head {
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    padding: 10px 14px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #334155;
  }
  .tax-metric-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 14px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 13px;
  }
  .tax-metric-row:last-child {
    border-bottom: none;
  }
  .tax-metric-label {
    color: #475569;
  }
  .tax-metric-val {
    font-weight: 600;
    color: #0f172a;
    font-variant-numeric: tabular-nums;
  }
  .tax-metric-total {
    background: #f8fafc;
    font-weight: 700;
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
        <div class="table-responsive">
          <table class="table table-bordered table-sm align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th style="width: 28%;">Perusahaan</th>
                <th style="width: 26%;">NPWP</th>
                <th style="width: 20%;">Status PKP</th>
                <th style="width: 14%;">Tarif PPN (%)</th>
                <th style="width: 12%;" class="text-center">Aksi</th>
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
                    <?php $isRowPkp = ((int)($c->is_pkp ?? 0) === 1); ?>
                    <input type="number" step="0.01" class="form-control form-control-sm text-end inp-ppn-tarif" value="<?= $isRowPkp ? number_format((float)($c->ppn_tarif ?? 11), 2, '.', '') : '0.00'; ?>" <?= $isRowPkp ? '' : 'disabled'; ?>>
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
          <div class="col-md-4 kpi-main">
            <div class="tax-kpi">
              <div class="tax-kpi-label">Jumlah Invoice (Approved)</div>
              <p class="tax-kpi-value" id="sum-jml">0</p>
            </div>
          </div>
          <div class="col-md-4 kpi-main">
            <div class="tax-kpi">
              <div class="tax-kpi-label">Total Omzet / DPP</div>
              <p class="tax-kpi-value" id="sum-omzet">Rp 0,00</p>
            </div>
          </div>
          <div class="col-md-3 d-none" id="kpi-ppn-box">
            <div class="tax-kpi">
              <div class="tax-kpi-label">PPN Keluaran</div>
              <p class="tax-kpi-value" id="sum-ppn">Rp 0,00</p>
            </div>
          </div>
          <div class="col-md-4 kpi-main">
            <div class="tax-kpi">
              <div class="tax-kpi-label" id="sum-pph-title">Estimasi PPh</div>
              <p class="tax-kpi-value" id="sum-pph">Rp 0,00</p>
              <div class="small text-muted mt-1" id="sum-pph-note">-</div>
            </div>
          </div>
        </div>

        <div class="row g-3 mb-3" id="pph-badan-box">
          <div class="col-md-6">
            <div class="tax-panel h-100">
              <div class="tax-panel-head">Ringkasan Laba Rugi (Dasar PPh Badan)</div>
              <div class="tax-metric-row">
                <span class="tax-metric-label">Total Omzet / Penjualan (DPP)</span>
                <span class="tax-metric-val" id="pb-omzet">Rp 0,00</span>
              </div>
              <div class="tax-metric-row">
                <span class="tax-metric-label">Total Biaya Produksi (Pemakaian Bahan/BTK)</span>
                <span class="tax-metric-val text-danger" id="pb-pembelian">Rp 0,00</span>
              </div>
              <div class="tax-metric-row">
                <span class="tax-metric-label">Total Beban Operasional</span>
                <span class="tax-metric-val text-danger" id="pb-beban">Rp 0,00</span>
              </div>
              <div class="tax-metric-row tax-metric-total">
                <span class="tax-metric-label">Laba Bersih Estimasi</span>
                <span class="tax-metric-val" id="pb-laba">Rp 0,00</span>
              </div>
              <div class="tax-metric-row bg-light">
                <span class="tax-metric-label small text-muted">Info Cash-In (Menu Laba Rugi: DP + CR)</span>
                <span class="tax-metric-val small text-muted" id="pb-cashin">Rp 0,00</span>
              </div>
              <div class="tax-metric-row bg-light">
                <span class="tax-metric-label small text-muted">Selisih Beda Waktu / Uang Muka (Non-Objek PPh)</span>
                <span class="tax-metric-val small text-muted">
                  <span id="pb-selisih-cashin">Rp 0,00</span>
                  <button type="button" id="btn-detail-selisih" class="btn btn-sm btn-outline-secondary ms-2 py-0 px-2" style="font-size:11px;">Detail</button>
                </span>
              </div>
            </div>
          </div>

          <div class="col-md-6 d-none" id="pph-badan-panel">
            <div class="tax-panel h-100">
              <div class="tax-panel-head">Rincian Hitung PPh Badan (Pasal 31E)</div>
              <div class="tax-metric-row">
                <span class="tax-metric-label">Porsi Laba Kena 11% (Fasilitas s/d 4,8M)</span>
                <span class="tax-metric-val"><span id="pb-laba11">Rp 0,00</span> <small class="text-muted ms-1">(Pajak: <span id="pb-pajak11">Rp 0,00</span>)</small></span>
              </div>
              <div class="tax-metric-row">
                <span class="tax-metric-label">Porsi Laba Kena 22% (Non-Fasilitas)</span>
                <span class="tax-metric-val"><span id="pb-laba22">Rp 0,00</span> <small class="text-muted ms-1">(Pajak: <span id="pb-pajak22">Rp 0,00</span>)</small></span>
              </div>
              <div class="tax-metric-row">
                <span class="tax-metric-label">Estimasi Total PPh Badan (1 Tahun)</span>
                <span class="tax-metric-val" id="pb-total-badan">Rp 0,00</span>
              </div>
              <div class="tax-metric-row tax-metric-total">
                <span class="tax-metric-label">Estimasi Cicilan PPh 25 / Bulan</span>
                <span class="tax-metric-val" id="pb-pph25">Rp 0,00</span>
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
                <th style="width: 12%;" class="text-end col-ppn d-none">PPN Keluaran</th>
                <th style="width: 12%;" class="text-end col-pph d-none">Estimasi PPh</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td colspan="8" class="text-center text-muted py-3">Memuat data laporan pajak...</td>
              </tr>
            </tbody>
            <tfoot class="table-light fw-bold" id="tbl-pajak-foot">
              <tr>
                <td colspan="5" class="text-end">TOTAL</td>
                <td class="text-end" id="foot-omzet">Rp 0,00</td>
                <td class="text-end col-ppn d-none" id="foot-ppn">Rp 0,00</td>
                <td class="text-end col-pph d-none" id="foot-pph">Rp 0,00</td>
              </tr>
            </tfoot>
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

  $(document).on('change', '.inp-is-pkp', function () {
    const tr = $(this).closest('tr');
    const isPkp = $(this).val() == '1';
    const inpPpn = tr.find('.inp-ppn-tarif');
    if (isPkp) {
      inpPpn.prop('disabled', false);
      if ((parseFloat(inpPpn.val()) || 0) <= 0) inpPpn.val('11.00');
    } else {
      inpPpn.val('0.00').prop('disabled', true);
    }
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
    }, function (res) {
      btn.prop('disabled', false);
      if (res.status) {
        toastr.success(res.message);
        if ($('#filter_perusahaan').val() == id) {
          loadPreview(false);
        }
      } else {
        toastr.error(res.message || 'Gagal menyimpan pengaturan.');
      }
    }, 'json').fail(function () {
      btn.prop('disabled', false);
      toastr.error('Terjadi kesalahan jaringan.');
    });
  });

  function loadPreview(showToast = false) {
    const btn = $('#btn-generate-pajak');
    const idPerusahaan = $('#filter_perusahaan').val();
    const tahun = $('#filter_tahun').val();
    const bulan = $('#filter_bulan').val();

    btn.prop('disabled', true).html('<i class="fa fa-sync fa-spin me-1"></i> Memuat...');

    $.post('<?= base_url('keuangan/pajak/preview'); ?>', {
      id_perusahaan: idPerusahaan,
      tahun: tahun,
      bulan: bulan,
    }, function (res) {
      btn.prop('disabled', false).html('<i class="fa fa-sync me-1"></i> Generate');
      if (!res.status || !res.data) {
        toastr.error(res.message || 'Gagal memuat data.');
        return;
      }

      const d = res.data;
      const st = d.setting;
      const sm = d.summary;
      const rows = d.rows || [];

      const skemaRedaksi = st.skema_pph === 'PPH_FINAL_05'
        ? 'PPh Final UMKM (0,5%)'
        : 'PPh Badan (Pasal 31E: 11% + 22%)';
      const badgeCls = st.is_pkp ? 'badge-pkp' : 'badge-nonpkp';
      $('#badge-status-perusahaan').html(
        `<span class="badge ${badgeCls} px-2 py-1 me-1">${st.status_pkp_label}</span>` +
        `<span class="badge bg-light text-dark border px-2 py-1">${skemaRedaksi}</span>`
      );

      $('#sum-jml').text(sm.jumlah_invoice);
      $('#sum-omzet').text(fmtRp(sm.total_omzet));
      $('#sum-ppn').text(fmtRp(sm.total_ppn_keluaran));
      $('#sum-pph').text(fmtRp(sm.total_pph_estimasi));

      if (st.is_pkp) {
        $('.kpi-main').removeClass('col-md-4').addClass('col-md-3');
        $('#kpi-ppn-box').removeClass('d-none');
        $('.col-ppn').removeClass('d-none');
      } else {
        $('.kpi-main').removeClass('col-md-3').addClass('col-md-4');
        $('#kpi-ppn-box').addClass('d-none');
        $('.col-ppn').addClass('d-none');
      }

      const showRowPph = st.skema_pph === 'PPH_FINAL_05';
      if (showRowPph) {
        $('#sum-pph-title').text('Estimasi PPh Final UMKM (0,5%)');
        $('#sum-pph-note').text('Omzet tahunan ≤ Rp 4,8 Miliar (0,5% × Omzet)');
        $('#pph-badan-panel').addClass('d-none');
        $('.col-pph').removeClass('d-none');
      } else {
        $('#sum-pph-title').text('Estimasi PPh Badan (Pasal 31E)');
        $('#sum-pph-note').text('Omzet tahunan > Rp 4,8 Miliar (11% + 22% Laba Bersih)');
        $('#pph-badan-panel').removeClass('d-none');
        $('.col-pph').addClass('d-none');
      }

      if (d.pph_badan_detail) {
        const pb = d.pph_badan_detail;
        $('#pb-omzet').text(fmtRp(sm.total_omzet));
        $('#pb-pembelian').text(fmtRp(pb.total_pembelian));
        $('#pb-beban').text(fmtRp(pb.total_beban));

        const labaVal = parseFloat(pb.laba_bersih) || 0;
        if (labaVal < 0) {
          $('#pb-laba').removeClass('text-success').addClass('text-danger').text('-' + fmtRp(Math.abs(labaVal)) + ' (Rugi)');
        } else {
          $('#pb-laba').removeClass('text-danger').addClass('text-success').text(fmtRp(labaVal));
        }

        $('#pb-total-badan').text(fmtRp(pb.total_pajak_badan));
        $('#pb-pph25').text(fmtRp(pb.angsuran_pph25_bulanan));
        $('#pb-cashin').text(fmtRp(pb.cash_in_laba_rugi));
        const selVal = parseFloat(pb.selisih_cash_in) || 0;
        $('#pb-selisih-cashin').text((selVal >= 0 ? '+' : '-') + fmtRp(Math.abs(selVal)));
        $('#pb-laba11').text(fmtRp(pb.laba_fasilitas_11));
        $('#pb-pajak11').text(fmtRp(pb.pajak_fasilitas_11));
        $('#pb-laba22').text(fmtRp(pb.laba_non_fasilitas_22));
        $('#pb-pajak22').text(fmtRp(pb.pajak_non_fasilitas_22));
      }

      const tbody = $('#tbl-pajak-preview tbody');
      tbody.empty();

      let sumPphBaris = 0;
      const ppnColCls = st.is_pkp ? 'text-end col-ppn' : 'text-end col-ppn d-none';
      const pphColCls = showRowPph ? 'text-end col-pph' : 'text-end col-pph d-none';
      const emptyColspan = 6 + (st.is_pkp ? 1 : 0) + (showRowPph ? 1 : 0);
      if (rows.length === 0) {
        tbody.append(`<tr><td colspan="${emptyColspan}" class="text-center text-muted py-3">Tidak ada data invoice Approved pada periode ini.</td></tr>`);
      } else {
        rows.forEach((r, i) => {
          sumPphBaris += (parseFloat(r.pph_estimasi) || 0);
          tbody.append(`
            <tr>
              <td class="text-center">${i + 1}</td>
              <td>${r.tgl_transaksi || '-'}</td>
              <td class="fw-semibold">${r.kode_invoice || '-'}</td>
              <td>${r.nama_buyer || '-'}</td>
              <td>${r.npwp_buyer || '-'}</td>
              <td class="text-end">${fmtRp(r.dpp)}</td>
              <td class="${ppnColCls}">${fmtRp(r.ppn_estimasi)}</td>
              <td class="${pphColCls}">${fmtRp(r.pph_estimasi)}</td>
            </tr>
          `);
        });
      }

      $('#foot-omzet').text(fmtRp(sm.total_omzet));
      $('#foot-ppn').text(fmtRp(sm.total_ppn_keluaran));
      $('#foot-pph').text(fmtRp(showRowPph ? sumPphBaris : sm.total_pph_estimasi));

      if (showToast) {
        toastr.success(`Laporan pajak diperbarui (${sm.jumlah_invoice} invoice).`);
      }
    }, 'json').fail(function () {
      btn.prop('disabled', false).html('<i class="fa fa-sync me-1"></i> Generate');
      toastr.error('Gagal mengambil data laporan pajak.');
    });
  }

  $('#btn-generate-pajak').on('click', function () {
    loadPreview(true);
  });

  $('#filter_perusahaan, #filter_tahun, #filter_bulan').on('change', function () {
    loadPreview(false);
  });

  $('#btn-export-pajak').on('click', function () {
    const idPerusahaan = $('#filter_perusahaan').val();
    const tahun = $('#filter_tahun').val();
    const bulan = $('#filter_bulan').val();
    window.open('<?= base_url('keuangan/pajak/export-excel'); ?>/' + idPerusahaan + '/' + tahun + '/' + bulan, '_blank');
  });

  loadPreview(false);

  $('#btn-detail-selisih').on('click', function () {
    const idPerusahaan = $('#filter_perusahaan').val();
    const tahun = $('#filter_tahun').val();
    const bulan = $('#filter_bulan').val();

    $('#selisih-loading').removeClass('d-none');
    $('#selisih-content').addClass('d-none');
    const modalEl = document.getElementById('modalDetailSelisih');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();

    $.post('<?= base_url('keuangan/pajak/selisih-detail'); ?>', {
      id_perusahaan: idPerusahaan,
      tahun: tahun,
      bulan: bulan,
    }, function (res) {
      $('#selisih-loading').addClass('d-none');
      if (!res.status || !res.data) {
        toastr.error(res.message || 'Gagal memuat rincian selisih.');
        return;
      }

      const d = res.data;
      const sm = d.summary;
      const rows = d.rows || [];
      $('#sd-omzet').text(fmtRp(sm.omzet_invoice));
      $('#sd-dp').text(fmtRp(sm.dp_periode));
      $('#sd-cr').text(fmtRp(sm.cr_periode));
      $('#sd-cashin').text(fmtRp(sm.cash_in));
      $('#sd-selisih').text((sm.selisih >= 0 ? '+' : '-') + fmtRp(Math.abs(sm.selisih)));

      const tb = $('#tbl-sd-so tbody').empty();
      let sumNilaiSo = 0, sumDpPrev = 0, sumCrPrev = 0, sumDp = 0, sumCr = 0, sumCash = 0, sumOmz = 0, sumSel = 0, sumSelAkum = 0;
      if (rows.length === 0) {
        tb.append('<tr><td colspan="12" class="text-center text-muted py-3">Tidak ada selisih per SO pada periode ini.</td></tr>');
      } else {
        rows.forEach((r, i) => {
          const nSo = parseFloat(r.nilai_so) || 0;
          const dpPrev = parseFloat(r.dp_sebelumnya) || 0;
          const crPrev = parseFloat(r.cr_sebelumnya) || 0;
          const dp = parseFloat(r.dp_periode) || 0;
          const cr = parseFloat(r.cr_periode) || 0;
          const cash = parseFloat(r.cash_in) || 0;
          const omz = parseFloat(r.omzet_invoice) || 0;
          const sel = parseFloat(r.selisih) || 0;
          const selAkum = parseFloat(r.selisih_akumulasi) || 0;
          sumNilaiSo += nSo; sumDpPrev += dpPrev; sumCrPrev += crPrev; sumDp += dp; sumCr += cr; sumCash += cash; sumOmz += omz; sumSel += sel; sumSelAkum += selAkum;
          const selCls = sel >= 0 ? 'text-primary' : 'text-danger';
          const selTxt = (sel >= 0 ? '+' : '-') + fmtRp(Math.abs(sel));
          const akumCls = Math.abs(selAkum) <= 0.01 ? 'text-success' : (selAkum > 0 ? 'text-primary' : 'text-danger');
          const akumTxt = Math.abs(selAkum) <= 0.01 ? 'Rp 0,00' : ((selAkum >= 0 ? '+' : '-') + fmtRp(Math.abs(selAkum)));
          tb.append(`
            <tr>
              <td class="text-center">${i + 1}</td>
              <td class="fw-semibold">${r.kode_so}</td>
              <td>${r.buyer || '-'}</td>
              <td class="text-end">${fmtRp(nSo)}</td>
              <td class="text-end text-muted">${fmtRp(dpPrev)}</td>
              <td class="text-end text-muted">${fmtRp(crPrev)}</td>
              <td class="text-end">${fmtRp(dp)}</td>
              <td class="text-end">${fmtRp(cr)}</td>
              <td class="text-end fw-semibold">${fmtRp(cash)}</td>
              <td class="text-end fw-semibold">${fmtRp(omz)}</td>
              <td class="text-end fw-bold ${selCls}">${selTxt}</td>
              <td class="text-end fw-bold ${akumCls}">${akumTxt}</td>
            </tr>
          `);
        });
      }
      $('#foot-sd-nilai-so').text(fmtRp(sumNilaiSo));
      $('#foot-sd-dp-prev').text(fmtRp(sumDpPrev));
      $('#foot-sd-cr-prev').text(fmtRp(sumCrPrev));
      $('#foot-sd-dp').text(fmtRp(sumDp));
      $('#foot-sd-cr').text(fmtRp(sumCr));
      $('#foot-sd-cash').text(fmtRp(sumCash));
      $('#foot-sd-omz').text(fmtRp(sumOmz));
      $('#foot-sd-sel').text((sumSel >= 0 ? '+' : '-') + fmtRp(Math.abs(sumSel)));
      $('#foot-sd-sel-akum').text((sumSelAkum >= 0 ? '+' : '-') + fmtRp(Math.abs(sumSelAkum)));

      $('#selisih-content').removeClass('d-none');
    }, 'json').fail(function () {
      $('#selisih-loading').addClass('d-none');
      toastr.error('Terjadi kesalahan saat memuat rincian selisih.');
    });
  });
});
</script>

<div class="modal fade" id="modalDetailSelisih" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable" style="max-width:92%;">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Rincian Selisih Omzet Pajak vs Cash-In per Nomor SO</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="selisih-loading" class="text-center py-4 text-muted">Memuat rincian selisih...</div>
        <div id="selisih-content" class="d-none">
          <div class="row g-2 mb-3">
            <div class="col-md-2">
              <div class="tax-kpi h-100">
                <div class="tax-kpi-label">Total DP (Periode)</div>
                <div class="fw-bold" id="sd-dp">Rp 0,00</div>
              </div>
            </div>
            <div class="col-md-2">
              <div class="tax-kpi h-100">
                <div class="tax-kpi-label">Total CR (Periode)</div>
                <div class="fw-bold" id="sd-cr">Rp 0,00</div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="tax-kpi h-100">
                <div class="tax-kpi-label">Total Cash-In (DP + CR)</div>
                <div class="fw-bold" id="sd-cashin">Rp 0,00</div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="tax-kpi h-100">
                <div class="tax-kpi-label">Total Omzet (Invoice Approved)</div>
                <div class="fw-bold" id="sd-omzet">Rp 0,00</div>
              </div>
            </div>
            <div class="col-md-2">
              <div class="tax-kpi h-100 bg-light">
                <div class="tax-kpi-label">Selisih (Cash-In − Omzet)</div>
                <div class="fw-bold" id="sd-selisih">Rp 0,00</div>
              </div>
            </div>
          </div>

          <div class="table-responsive">
            <table class="table table-bordered table-sm table-hover mb-0" id="tbl-sd-so">
              <thead class="table-light">
                <tr>
                  <th class="text-center" style="width:3%;">No</th>
                  <th style="width:10%;">No. SO</th>
                  <th style="width:10%;">Buyer</th>
                  <th class="text-end" style="width:8%;">Nilai SO</th>
                  <th class="text-end" style="width:8%;">DP Tahun Lalu</th>
                  <th class="text-end" style="width:8%;">CR Tahun Lalu</th>
                  <th class="text-end" style="width:8%;">DP</th>
                  <th class="text-end" style="width:9%;">Pelunasan CR</th>
                  <th class="text-end" style="width:9%;">Cash-In (DP+CR)</th>
                  <th class="text-end" style="width:9%;">Omzet Invoice</th>
                  <th class="text-end" style="width:9%;">Selisih Periode</th>
                  <th class="text-end" style="width:9%;">Selisih Akumulasi</th>
                </tr>
              </thead>
              <tbody></tbody>
              <tfoot class="table-light fw-bold">
                <tr>
                  <td colspan="3" class="text-end">TOTAL SELISIH PER SO</td>
                  <td class="text-end" id="foot-sd-nilai-so">Rp 0,00</td>
                  <td class="text-end text-muted" id="foot-sd-dp-prev">Rp 0,00</td>
                  <td class="text-end text-muted" id="foot-sd-cr-prev">Rp 0,00</td>
                  <td class="text-end" id="foot-sd-dp">Rp 0,00</td>
                  <td class="text-end" id="foot-sd-cr">Rp 0,00</td>
                  <td class="text-end" id="foot-sd-cash">Rp 0,00</td>
                  <td class="text-end" id="foot-sd-omz">Rp 0,00</td>
                  <td class="text-end" id="foot-sd-sel">Rp 0,00</td>
                  <td class="text-end" id="foot-sd-sel-akum">Rp 0,00</td>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection('script'); ?>
<?= $this->endSection('content'); ?>
