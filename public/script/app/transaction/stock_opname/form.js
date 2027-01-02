$(function () {
    let allItems = [];
    const saveTimers = {};
    const pendingItems = {};
    const isApproved = $('#is_approved').val() === '1';

    // Default gudang & jenis barang (BENANG RAJUT) jika dokumen baru
    if (parseInt($('#id_header').val(), 10) <= 0) {
        const selG = document.getElementById('id_gudang');
        if (selG) {
            const up = parseInt($(selG).attr('data-user-perusahaan'), 10) || 1;
            const opt = up === 2
                ? Array.from(selG.options).find(o => o.text.trim().toUpperCase() === 'CITRA KNITT' || o.value == '60')
                : Array.from(selG.options).find(o => o.text.trim().toLowerCase() === 'gudang utama' || o.value == '1');
            if (opt) $(selG).val(opt.value);
        }

        const selJb = document.getElementById('id_jenis_barang');
        if (selJb) {
            const optJb = Array.from(selJb.options).find(o => o.text.trim().toUpperCase() === 'BENANG RAJUT' || o.value == '2');
            if (optJb) $(selJb).val(optJb.value);
        }
    }

    if ($.fn.select2) {
        $('.select2').select2({ width: '100%' });
    }

    const fmtNum = (n) => (parseFloat(n) || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function showProcessLoading(title, text) {
        Swal.fire({
            title: title,
            text: text,
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
    }

    function itemKey(it) {
        return `${it.id_barang}|${it.lot_no}|${it.pack_id}`;
    }

    function checklistStorageKey() {
        const idHdr = parseInt($('#id_header').val(), 10) || 0;
        if (idHdr <= 0) return null;
        return `opname_chk_${idHdr}_${$('#id_gudang').val() || 0}_${$('#id_jenis_barang').val() || 'all'}`;
    }

    function saveChecklistState() {
        const key = checklistStorageKey();
        if (!key) return;
        try {
            const unchecked = allItems.filter(it => !it.is_checked).map(itemKey);
            sessionStorage.setItem(key, JSON.stringify({
                mode: 'unchecked',
                keys: unchecked
            }));
        } catch (e) {}
    }

    function restoreChecklistState() {
        const key = checklistStorageKey();
        let uncheckedSet = null;
        if (key) {
            try {
                const raw = sessionStorage.getItem(key);
                if (raw) {
                    const parsed = JSON.parse(raw);
                    if (parsed && Array.isArray(parsed.keys)) {
                        uncheckedSet = new Set(parsed.keys);
                    }
                }
            } catch (e) {}
        }

        allItems.forEach(it => {
            it.is_checked = uncheckedSet ? !uncheckedSet.has(itemKey(it)) : true;
        });
    }

    function updateCounters() {
        $('#sum-total-rows').text(allItems.length);
        const diffCount = allItems.filter(it => Math.abs(parseFloat(it.selisih) || 0) > 0.001).length;
        $('#sum-diff-rows').text(diffCount);
        const checkedCount = allItems.filter(it => it.is_checked).length;
        $('#sum-checked-rows').text(checkedCount);
        $('#chk-all-opname').prop('checked', allItems.length > 0 && checkedCount === allItems.length);
    }

    function renderTable() {
        const q = ($('#tb-search-opname').val() || '').trim().toLowerCase();
        const tbody = $('#tbl-opname-detail tbody').empty();

        const filtered = q === ''
            ? allItems
            : allItems.filter(it =>
                (it.kode_barang || '').toLowerCase().includes(q) ||
                (it.nama_barang || '').toLowerCase().includes(q) ||
                (it.lot_no || '').toLowerCase().includes(q)
            );

        if (filtered.length === 0) {
            tbody.append('<tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data stok yang cocok.</td></tr>');
            updateCounters();
            return;
        }

        const frag = document.createDocumentFragment();
        filtered.forEach((it, idx) => {
            const key = itemKey(it);
            const sel = parseFloat(it.selisih) || 0;
            const selCls = Math.abs(sel) <= 0.001 ? 'text-muted' : (sel > 0 ? 'text-success fw-bold' : 'text-danger fw-bold');
            const selTxt = (sel > 0 ? '+' : (sel < 0 ? '-' : '')) + fmtNum(Math.abs(sel));

            const tr = document.createElement('tr');
            tr.dataset.key = key;
            tr.innerHTML = `
                <td class="text-center">
                    <input type="checkbox" class="form-check-input chk-item-opname" ${it.is_checked ? 'checked' : ''} ${isApproved ? 'disabled' : ''}>
                </td>
                <td class="text-center">${idx + 1}</td>
                <td><span class="fw-semibold">${it.kode_barang}</span> - ${it.nama_barang}</td>
                <td>${it.lot_no}</td>
                <td class="text-center">${it.pack_name}</td>
                <td class="text-end">${fmtNum(it.qty_akhir)}</td>
                <td>
                    <input type="text" inputmode="decimal" class="form-control form-control-sm text-end inp-qty-fisik"
                           value="${(parseFloat(it.qty_fisik) || 0).toFixed(2)}" ${isApproved ? 'disabled' : ''}>
                </td>
                <td class="text-end cell-selisih ${selCls}">${selTxt}</td>
                <td>
                    <input type="text" class="form-control form-control-sm inp-ket-item" placeholder="Catatan..."
                           value="${(it.keterangan || '').replace(/"/g, '&quot;')}" ${isApproved ? 'disabled' : ''}>
                </td>
            `;
            frag.appendChild(tr);
        });
        tbody[0].appendChild(frag);
        updateCounters();
    }

    function loadStock() {
        const tbody = $('#tbl-opname-detail tbody');
        const btnLoad = $('#btn-load-stock');
        const origLoadHtml = btnLoad.html();
        btnLoad.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Memuat...');
        tbody.html('<tr><td colspan="9" class="text-center text-muted py-4"><i class="fa fa-spinner fa-spin me-1"></i> Memuat data persediaan...</td></tr>');

        $.post('/trans/stock-opname/load-stock', {
            id_header: $('#id_header').val(),
            id_gudang: $('#id_gudang').val(),
            id_jenis_barang: $('#id_jenis_barang').val()
        }, function (res) {
            if (!res.status) {
                tbody.html(`<tr><td colspan="9" class="text-center text-danger py-4">${res.message || 'Gagal memuat data.'}</td></tr>`);
                return;
            }
            allItems = Array.isArray(res.data) ? res.data : [];
            restoreChecklistState();
            renderTable();
        }, 'json').fail(function () {
            tbody.html('<tr><td colspan="9" class="text-center text-danger py-4">Gagal menghubungi server.</td></tr>');
        }).always(function () {
            btnLoad.prop('disabled', false).html(origLoadHtml);
        });
    }

    function sendAutoSaveItem(it) {
        return $.post('/trans/stock-opname/auto-save-item', {
            id_header: $('#id_header').val(),
            id_gudang: $('#id_gudang').val(),
            id_jenis_barang: $('#id_jenis_barang').val(),
            tanggal: $('#opname_tanggal').val(),
            keterangan_header: $('#opname_keterangan').val(),
            id_barang: it.id_barang,
            lot_no: it.lot_no,
            pack_id: it.pack_id,
            qty_sistem: it.qty_akhir,
            qty_fisik: it.qty_fisik,
            price: it.price,
            keterangan_item: it.keterangan
        }, function (res) {
            if (res.status && res.data) {
                if (parseInt($('#id_header').val(), 10) <= 0 && res.data.id_header) {
                    $('#id_header').val(res.data.id_header);
                    $('#kode-opname-badge').text(res.data.kode_opname);
                    $('#id_gudang, #id_jenis_barang').prop('disabled', true);
                }
                it.is_saved = true;
                $('#autosave-status').removeClass('bg-warning text-dark bg-danger text-white').addClass('bg-success text-white').text('Tersimpan otomatis');
            } else {
                $('#autosave-status').removeClass('bg-warning text-dark').addClass('bg-danger text-white').text('Gagal simpan');
                toastr.error(res.message || 'Gagal auto-simpan baris.');
            }
        }, 'json').fail(function () {
            $('#autosave-status').removeClass('bg-warning text-dark').addClass('bg-danger text-white').text('Gagal jaringan');
        });
    }

    function autoSaveRow(it) {
        if (isApproved) return;
        const key = itemKey(it);
        clearTimeout(saveTimers[key]);
        pendingItems[key] = it;
        $('#autosave-status').removeClass('bg-success bg-danger text-white').addClass('bg-warning text-dark').text('Menyimpan...');

        saveTimers[key] = setTimeout(function () {
            delete pendingItems[key];
            sendAutoSaveItem(it);
        }, 350);
    }

    $(document).on('input change', '.inp-qty-fisik', function () {
        const tr = $(this).closest('tr');
        const key = tr.data('key');
        const it = allItems.find(x => itemKey(x) === key);
        if (!it) return;

        const raw = ($(this).val() || '').toString().replace(',', '.').replace(/[^0-9.\-]/g, '');
        const qFisik = parseFloat(raw);
        it.qty_fisik = isNaN(qFisik) ? 0 : qFisik;
        it.selisih = Math.round((it.qty_fisik - (parseFloat(it.qty_akhir) || 0)) * 100) / 100;

        const cell = tr.find('.cell-selisih');
        const sel = it.selisih;
        cell.removeClass('text-muted text-success text-danger fw-bold');
        if (Math.abs(sel) <= 0.001) {
            cell.addClass('text-muted').text('0,00');
        } else if (sel > 0) {
            cell.addClass('text-success fw-bold').text('+' + fmtNum(sel));
        } else {
            cell.addClass('text-danger fw-bold').text('-' + fmtNum(Math.abs(sel)));
        }
        updateCounters();
        autoSaveRow(it);
    });

    $(document).on('blur', '.inp-qty-fisik', function () {
        const raw = ($(this).val() || '').toString().replace(',', '.');
        const num = parseFloat(raw);
        $(this).val((isNaN(num) ? 0 : num).toFixed(2));
    });

    $(document).on('change', '.inp-ket-item', function () {
        const tr = $(this).closest('tr');
        const key = tr.data('key');
        const it = allItems.find(x => itemKey(x) === key);
        if (!it) return;
        it.keterangan = $(this).val();
        autoSaveRow(it);
    });

    $('#opname_tanggal, #opname_keterangan').on('change', function () {
        if (isApproved || parseInt($('#id_header').val(), 10) <= 0) return;
        $.post('/trans/stock-opname/save-header', {
            id_header: $('#id_header').val(),
            tanggal: $('#opname_tanggal').val(),
            keterangan: $('#opname_keterangan').val()
        });
    });

    let searchThread = null;
    $('#tb-search-opname').on('keyup input', function () {
        clearTimeout(searchThread);
        searchThread = setTimeout(renderTable, 200);
    });

    $('#btn-load-stock').on('click', loadStock);
    $('#id_gudang, #id_jenis_barang').on('change', function () {
        if (parseInt($('#id_header').val(), 10) <= 0) {
            loadStock();
        }
    });

    $('#btn-save-draft').on('click', async function () {
        const btn = $(this);
        const origHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Menyimpan...');
        const isAddPage = window.location.pathname.indexOf('/trans/stock-opname/form/') === -1;
        const keys = Object.keys(pendingItems);

        showProcessLoading(
            'Menyimpan Draft...',
            keys.length > 0
                ? `Menyimpan ${keys.length} perubahan item & header dokumen.`
                : 'Menyimpan dokumen draft Stock Opname.'
        );

        try {
            for (const k of keys) {
                clearTimeout(saveTimers[k]);
                const it = pendingItems[k];
                delete pendingItems[k];
                if (it) await sendAutoSaveItem(it);
            }

            const res = await $.post('/trans/stock-opname/save-header', {
                id_header: $('#id_header').val(),
                id_gudang: $('#id_gudang').val(),
                id_jenis_barang: $('#id_jenis_barang').val(),
                tanggal: $('#opname_tanggal').val(),
                keterangan: $('#opname_keterangan').val()
            }, null, 'json');

            if (res.status) {
                if (res.id_header) $('#id_header').val(res.id_header);
                if (res.kode_opname) $('#kode-opname-badge').text(res.kode_opname);
                if (res.print_url) $('#btn-print-opname').attr('href', res.print_url).removeClass('d-none');
                $('#btn-approve-opname').removeClass('d-none');
                $('#autosave-status').removeClass('bg-warning text-dark bg-danger text-white').addClass('bg-success text-white').text('Draft Tersimpan');
                Swal.fire('Tersimpan', res.message || 'Draft berhasil disimpan.', 'success').then(() => {
                    if (isAddPage && res.redirect_url) {
                        window.location.href = res.redirect_url;
                    }
                });
            } else {
                Swal.fire('Gagal', res.message || 'Gagal menyimpan draft.', 'error');
            }
        } catch (e) {
            Swal.fire('Gagal', 'Terjadi kesalahan saat menyimpan draft.', 'error');
        } finally {
            btn.prop('disabled', false).html(origHtml);
        }
    });

    $(document).on('change', '.chk-item-opname', function () {
        const key = $(this).closest('tr').data('key');
        const it = allItems.find(x => itemKey(x) === key);
        if (!it) return;
        it.is_checked = $(this).is(':checked');
        saveChecklistState();
        updateCounters();
    });

    $('#chk-all-opname').on('change', function () {
        const checked = $(this).is(':checked');
        allItems.forEach(it => { it.is_checked = checked; });
        saveChecklistState();
        renderTable();
    });

    $('#btn-select-all-opname').on('click', function () {
        allItems.forEach(it => { it.is_checked = true; });
        saveChecklistState();
        renderTable();
    });

    $('#btn-clear-all-opname').on('click', function () {
        allItems.forEach(it => { it.is_checked = false; });
        saveChecklistState();
        renderTable();
    });

    $('#btn-print-worksheet').on('click', function () {
        const selected = allItems.filter(it => it.is_checked).map(it => ({
            kode_barang: it.kode_barang,
            nama_barang: it.nama_barang,
            lot_no: it.lot_no,
            pack_name: it.pack_name,
            qty_akhir: it.qty_akhir
        }));
        if (selected.length === 0) {
            toastr.warning('Pilih minimal 1 barang untuk dicetak pada Kertas Kerja.');
            return;
        }
        $('#ws_id_gudang').val($('#id_gudang').val());
        $('#ws_id_jenis_barang').val($('#id_jenis_barang').val());
        $('#ws_bulan').val($('#opname_bulan').val());
        $('#ws_tahun').val($('#opname_tahun').val());
        $('#ws_tanggal').val($('#opname_tanggal').val());
        $('#ws_kode_opname').val($('#kode-opname-badge').text());
        $('#ws_keterangan').val($('#opname_keterangan').val());
        $('#ws_items_json').val(JSON.stringify(selected));
        $('#frm-print-worksheet').submit();
    });

    $('#btn-cancel-opname').on('click', function () {
        const idHdr = parseInt($('#id_header').val(), 10) || 0;
        Swal.fire({
            title: 'Batalkan Draft Stock Opname?',
            text: idHdr > 0
                ? 'Seluruh angka yang sudah tersimpan pada draft ini akan dihapus.'
                : 'Penginputan akan dibatalkan dan kembali ke daftar Stock Opname.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'Ya, Batalkan',
            cancelButtonText: 'Lanjut Isi'
        }).then((result) => {
            if (!result.isConfirmed) return;
            if (idHdr <= 0) {
                window.location.href = '/trans/stock-opname';
                return;
            }
            const btn = $('#btn-cancel-opname').prop('disabled', true);
            showProcessLoading('Membatalkan Draft...', 'Sedang menghapus draft Stock Opname.');
            $.post('/trans/stock-opname/cancel', { id_header: idHdr }, function (res) {
                if (res.status) {
                    Swal.fire('Dibatalkan', res.message, 'success').then(() => {
                        window.location.href = '/trans/stock-opname';
                    });
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal membatalkan draft.', 'error');
                }
            }, 'json').fail(function () {
                Swal.fire('Gagal', 'Gagal menghubungi server saat membatalkan draft.', 'error');
            }).always(function () {
                btn.prop('disabled', false);
            });
        });
    });

    $('#btn-approve-opname').on('click', function () {
        const idHdr = parseInt($('#id_header').val(), 10) || 0;
        if (idHdr <= 0) {
            toastr.warning('Belum ada perubahan qty fisik yang tersimpan.');
            return;
        }
        const diffCount = allItems.filter(it => Math.abs(parseFloat(it.selisih) || 0) > 0.001).length;
        Swal.fire({
            title: 'Approve Stock Opname?',
            text: `Terdapat ${diffCount} item berselisih yang akan diposting ke Stock Card & Stock Balance.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Approve & Posting',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (!result.isConfirmed) return;
            const btn = $('#btn-approve-opname').prop('disabled', true);
            showProcessLoading(
                'Memposting Stock Opname...',
                `Sedang memposting ${diffCount} item ke kartu stok & menyinkronkan Stock Balance. Mohon tunggu...`
            );
            $.post('/trans/stock-opname/approve', { id_header: idHdr }, function (res) {
                if (res.status) {
                    Swal.fire('Berhasil', res.message, 'success').then(() => {
                        window.location.href = '/trans/stock-opname';
                    });
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal approve Stock Opname.', 'error');
                }
            }, 'json').fail(function () {
                Swal.fire('Gagal', 'Gagal menghubungi server saat approve Stock Opname.', 'error');
            }).always(function () {
                btn.prop('disabled', false);
            });
        });
    });

    loadStock();
});
