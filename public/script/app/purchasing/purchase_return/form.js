$(function () {
    let items = [];
    const isApproved = $('#is_approved').val() === '1';
    const idHeader = parseInt($('#id_header').val(), 10) || 0;

    const fmtRp = (n) => 'Rp ' + Math.round(parseFloat(n) || 0).toLocaleString('id-ID');
    const fmtNum = (n) => (parseFloat(n) || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function showProcessLoading(title, text) {
        Swal.fire({
            title: title,
            text: text,
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => Swal.showLoading()
        });
    }

    function recalcTotal() {
        let total = 0;
        items.forEach(it => {
            const q = parseFloat(it.qty_retur) || 0;
            const p = parseFloat(it.price) || 0;
            it.subtotal = Math.round(q * p);
            total += it.subtotal;
        });
        $('#total-retur-display').text(fmtRp(total));
    }

    function renderItems() {
        const tbody = $('#tbl-return-detail tbody').empty();
        if (items.length === 0) {
            tbody.append('<tr><td colspan="10" class="text-center text-muted py-4">Tidak ada item.</td></tr>');
            recalcTotal();
            return;
        }
        items.forEach((it, idx) => {
            const maxSisa = parseFloat(it.qty_sisa_retur ?? it.qty_receive) || 0;
            const qtyRetur = parseFloat(it.qty_retur) || 0;
            const sub = Math.round(qtyRetur * (parseFloat(it.price) || 0));
            const tr = $(`
                <tr data-idx="${idx}">
                    <td class="text-center">${idx + 1}</td>
                    <td><strong>${it.kode_barang}</strong> - ${it.nama_barang}</td>
                    <td>${it.nama_gudang || '-'}</td>
                    <td>${it.lot_no || '-'}</td>
                    <td class="text-center">${it.pack_name || it.pack_id}</td>
                    <td class="text-end">${fmtNum(maxSisa)}</td>
                    <td>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm text-end inp-qty-retur"
                               value="${qtyRetur.toFixed(2)}" ${isApproved ? 'disabled' : ''}>
                    </td>
                    <td class="text-end">${fmtRp(it.price)}</td>
                    <td class="text-end cell-sub">${fmtRp(sub)}</td>
                    <td>
                        <input type="text" class="form-control form-control-sm inp-ket-retur" placeholder="Alasan..."
                               value="${(it.keterangan || '').replace(/"/g, '&quot;')}" ${isApproved ? 'disabled' : ''}>
                    </td>
                </tr>
            `);
            tbody.append(tr);
        });
        recalcTotal();
    }

    function loadReceiveItems(idReceive, savedMap) {
        const excludeId = idHeader > 0 ? idHeader : '';
        $.getJSON(`/purchasing/purchase-return/receive-items/${idReceive}?exclude_id=${excludeId}`, function (res) {
            if (!res.status) return;
            items = (res.data || []).map(r => {
                const saved = savedMap ? savedMap[r.id_receive_detail] : null;
                return {
                    id_receive_detail: parseInt(r.id_receive_detail, 10),
                    id_barang: parseInt(r.id_barang, 10),
                    id_gudang: parseInt(r.id_gudang, 10),
                    kode_barang: r.kode_barang,
                    nama_barang: r.nama_barang,
                    nama_gudang: r.nama_gudang,
                    lot_no: r.lot_no,
                    pack_id: parseInt(r.pack_id, 10),
                    pack_name: r.pack_name,
                    qty_receive: parseFloat(r.qty_receive) || 0,
                    qty_sisa_retur: parseFloat(r.qty_sisa_retur) || 0,
                    qty_retur: saved ? (parseFloat(saved.qty_retur) || 0) : 0,
                    price: saved ? (parseFloat(saved.price) || 0) : (parseFloat(r.price) || 0),
                    keterangan: saved ? (saved.keterangan || '') : ''
                };
            });
            renderItems();
        });
    }

    if (idHeader > 0) {
        const savedRaw = JSON.parse($('#saved_details_json').val() || '[]');
        if (isApproved) {
            items = savedRaw.map(r => ({
                id_receive_detail: parseInt(r.id_receive_detail, 10),
                id_barang: parseInt(r.id_barang, 10),
                id_gudang: parseInt(r.id_gudang, 10),
                kode_barang: r.kode_barang,
                nama_barang: r.nama_barang,
                nama_gudang: r.nama_gudang,
                lot_no: r.lot_no,
                pack_id: parseInt(r.pack_id, 10),
                pack_name: r.pack_name,
                qty_receive: parseFloat(r.qty_receive) || 0,
                qty_sisa_retur: parseFloat(r.qty_receive) || 0,
                qty_retur: parseFloat(r.qty_retur) || 0,
                price: parseFloat(r.price) || 0,
                keterangan: r.keterangan || ''
            }));
            renderItems();
        } else {
            const savedMap = {};
            savedRaw.forEach(r => { savedMap[r.id_receive_detail] = r; });
            loadReceiveItems(parseInt($('#id_receive').val(), 10), savedMap);
        }
    }

    function loadModalReceives(q) {
        $.getJSON('/purchasing/purchase-return/receive-list', { q: q || '' }, function (res) {
            const tbody = $('#tbl-receive-modal tbody').empty();
            (res.data || []).forEach(r => {
                const tr = $(`
                    <tr>
                        <td><strong>${r.rec_no}</strong></td>
                        <td>${(r.rec_date || '').substring(0, 10)}</td>
                        <td>${r.po_no}</td>
                        <td>${r.nama_vendor}</td>
                        <td class="text-end">${fmtRp(r.po_total)}</td>
                        <td class="text-end">${fmtRp(r.po_paid)}</td>
                        <td class="text-center"><button type="button" class="btn btn-xs btn-primary btn-choose-rec">Pilih</button></td>
                    </tr>
                `);
                tr.find('.btn-choose-rec').on('click', function () {
                    $('#id_receive').val(r.id);
                    $('#id_po').val(r.id_po);
                    $('#id_vendor').val(r.id_vendor);
                    $('#rec_no_display').val(r.rec_no);
                    $('#po_no_display').val(r.po_no);
                    $('#vendor_display').val(r.nama_vendor);
                    $('#modal-pick-receive').modal('hide');
                    loadReceiveItems(r.id, null);
                });
                tbody.append(tr);
            });
        });
    }

    $('#btn-pick-receive').on('click', function () {
        loadModalReceives('');
        $('#modal-pick-receive').modal('show');
    });

    let recSearchTimer = null;
    $('#search-receive-modal').on('keyup input', function () {
        clearTimeout(recSearchTimer);
        const q = $(this).val();
        recSearchTimer = setTimeout(() => loadModalReceives(q), 250);
    });

    $(document).on('input change', '.inp-qty-retur', function () {
        const tr = $(this).closest('tr');
        const idx = parseInt(tr.data('idx'), 10);
        const it = items[idx];
        if (!it) return;

        const raw = ($(this).val() || '').toString().replace(',', '.').replace(/[^0-9.]/g, '');
        let val = parseFloat(raw) || 0;
        const maxSisa = parseFloat(it.qty_sisa_retur) || 0;
        if (val > maxSisa) {
            val = maxSisa;
            $(this).val(val.toFixed(2));
            toastr.warning(`Qty retur maksimal ${maxSisa.toFixed(2)}`);
        }
        it.qty_retur = val;
        tr.find('.cell-sub').text(fmtRp(Math.round(val * (parseFloat(it.price) || 0))));
        recalcTotal();
    });

    $(document).on('blur', '.inp-qty-retur', function () {
        const num = parseFloat(($(this).val() || '').toString().replace(',', '.')) || 0;
        $(this).val(num.toFixed(2));
    });

    $(document).on('input change', '.inp-ket-retur', function () {
        const idx = parseInt($(this).closest('tr').data('idx'), 10);
        if (items[idx]) items[idx].keterangan = $(this).val();
    });

    $('#btn-save-return').on('click', function () {
        showProcessLoading('Menyimpan Draft...', 'Menyimpan data Retur Pembelian.');
        $.post('/purchasing/purchase-return/save', {
            id_header: $('#id_header').val(),
            id_receive: $('#id_receive').val(),
            id_po: $('#id_po').val(),
            id_vendor: $('#id_vendor').val(),
            tanggal: $('#retur_tanggal').val(),
            keterangan: $('#retur_keterangan').val(),
            items_json: JSON.stringify(items)
        }, function (res) {
            if (res.status) {
                Swal.fire('Tersimpan', res.message, 'success').then(() => {
                    if (res.redirect_url) window.location.href = res.redirect_url;
                });
            } else {
                Swal.fire('Gagal', res.message || 'Gagal menyimpan.', 'error');
            }
        }, 'json').fail(() => Swal.fire('Gagal', 'Gagal menghubungi server.', 'error'));
    });

    $('#btn-approve-return').on('click', function () {
        Swal.fire({
            title: 'Approve Retur Pembelian?',
            text: 'Stok akan dikurangi dan diposting ke Stock Card, Stock Balance, serta memotong hutang / menjadi kredit supplier.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Approve & Posting',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (!result.isConfirmed) return;
            showProcessLoading('Memposting Retur Pembelian...', 'Mengurangi stok, sinkronisasi Stock Balance, & memperbarui hutang PO...');
            $.post('/purchasing/purchase-return/approve', { id_header: $('#id_header').val() }, function (res) {
                if (res.status) {
                    Swal.fire('Berhasil', res.message, 'success').then(() => {
                        window.location.href = '/purchasing/purchase-return';
                    });
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal approve.', 'error');
                }
            }, 'json').fail(() => Swal.fire('Gagal', 'Gagal menghubungi server.', 'error'));
        });
    });
});
