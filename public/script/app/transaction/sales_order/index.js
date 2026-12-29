

const appUrl = (path) => {
    let base = (typeof baseUrl !== 'undefined' && baseUrl) ? baseUrl : ((typeof BASE_URL !== 'undefined' && BASE_URL) ? BASE_URL : '/');
    if (!base.endsWith('/')) base += '/';
    return base + path.replace(/^\//, '');
};

$(document).ready(function () {

    if (typeof flashError !== 'undefined' && flashError !== '') {
        Swal.fire({
            icon: 'error',
            title: 'Gagal',
            text: flashError,
        });
    }

    $("[data-politespace]").politespace();

    const inpData = $('#data_id');
    const inpRole = $('#role_id');
    const inpNoSalesOrder = $('#no_sales_order');
    const inpRefPo = $('#ref_po');
    const inpDeskripsi = $('#desc_style');
    const inpStyle = $('#style');
    const inprepeat = $('#repeat_inp');
    const inpBuyer = $('#select_buyer');
    const inpTglTransaksi = $('#tgl_sales_order');
    const inpTglDeadline = $('#tgl_deadline');
    const inpTglDeadlineDua = $('#tgl_deadline_dua');
    const inpKetSalesOrder = $('#ket_sales_order');
    const dpRekeningOptionsHtml = $('#dp-rekening-template').html() || '<option value=""></option>';
    const defaultKasBesarId = (() => {
        let foundId = '';
        $('#dp-rekening-template option').each(function () {
            if ($(this).text().toUpperCase().includes('KAS BESAR')) {
                foundId = $(this).val();
                return false;
            }
        });
        return foundId;
    })();

    function getTodayIso() {
        const d = new Date();
        const yyyy = d.getFullYear();
        const mm = String(d.getMonth() + 1).padStart(2, '0');
        const dd = String(d.getDate()).padStart(2, '0');
        return `${yyyy}-${mm}-${dd}`;
    }

    function formatDpNominal(val) {
        const num = Math.round(parseFloat(String(val ?? '0').replace(/[^\d.-]/g, '')) || 0);
        return num > 0 ? num.toLocaleString('id-ID') : '0';
    }

    function parseDpNominal(val) {
        if (typeof val === 'number') return isFinite(val) ? val : 0;
        let s = String(val ?? '').trim();
        if (!s) return 0;
        // Jika format DB "80000000.00" (titik diikuti tepat 1-2 digit desimal di akhir)
        if (/^\d+\.\d{1,2}$/.test(s)) {
            return Math.round(parseFloat(s) || 0);
        }
        // Format Indonesia "80.000.000" atau "80.000.000,00"
        s = s.replace(/,\d*$/, '').replace(/\./g, '').replace(/[^\d-]/g, '');
        return parseInt(s, 10) || 0;
    }

    function updateTotalDp() {
        let total = 0;
        $('#tbl-so-dp tbody tr').each(function (idx) {
            $(this).find('.dp-row-no').text(idx + 1);
            total += parseDpNominal($(this).find('.dp-nominal').val());
        });
        $('#total-dp-display').text('Rp ' + total.toLocaleString('id-ID'));
    }

    function addDpRow(item = {}) {
        const nominalNum = parseDpNominal(item.nominal !== undefined && item.nominal !== null ? item.nominal : 0);
        const nominalFormatted = formatDpNominal(nominalNum);
        const tglDp = item.tgl_dp ? formatterDate(item.tgl_dp) : '';
        const typeDp = item.type_dp || '';

        const tr = $(`
            <tr>
                <td class="text-center dp-row-no fw-bold">1</td>
                <td><input type="text" inputmode="numeric" class="form-control form-control-sm text-end dp-nominal" value="${nominalFormatted}"></td>
                <td><input type="text" class="form-control form-control-sm dp-tgl datepicker" placeholder="Pilih tgl dp" value="${tglDp}"></td>
                <td><select class="form-select form-select-sm dp-type">${dpRekeningOptionsHtml}</select></td>
                <td class="text-center">
                    <button type="button" class="btn btn-xs btn-danger btn-remove-dp" title="Hapus DP"><i class="fa fa-trash"></i></button>
                </td>
            </tr>
        `);

        $('#tbl-so-dp tbody').append(tr);
        tr.find('.dp-type').val(typeDp).select2({
            dropdownParent: isModal,
            placeholder: '-- Pilih Tipe Bayar --',
            allowClear: true,
            width: '100%'
        });

        const $tglInput = tr.find('.dp-tgl');
        if ($.fn.datepicker && $.fn.datepicker.DPGlobal) {
            $tglInput.datepicker({
                format: 'dd MM yyyy',
                autoclose: true,
                todayHighlight: true,
                language: 'id'
            });
        } else if ($.fn.datepicker) {
            $tglInput.datepicker({
                dateFormat: 'dd MM yy',
                changeMonth: true,
                changeYear: true,
                monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
                monthNamesShort: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'],
                dayNamesMin: ['Mg', 'Sn', 'Sl', 'Rb', 'Km', 'Jm', 'Sb']
            });
        }
        $tglInput.val(tglDp);
        updateTotalDp();
    }

    function renderDpRows(list) {
        $('#tbl-so-dp tbody').empty();
        if (Array.isArray(list) && list.length > 0) {
            list.forEach(item => addDpRow(item));
        } else {
            addDpRow({ nominal: 0, tgl_dp: getTodayIso(), type_dp: defaultKasBesarId });
        }
    }

    function collectDpRows() {
        const rows = [];
        $('#tbl-so-dp tbody tr').each(function (idx) {
            const nominal = parseDpNominal($(this).find('.dp-nominal').val());
            const rawTgl = $(this).find('.dp-tgl').val() || '';
            const tglSql = rawTgl !== '' ? formatLocaleDate(rawTgl) : '';
            const typeDp = $(this).find('.dp-type').val() || '';
            if (nominal > 0) {
                rows.push({
                    urutan: rows.length + 1,
                    nominal: nominal,
                    tgl_dp: tglSql,
                    type_dp: typeDp
                });
            }
        });
        return rows;
    }

    $(document).on('focus', '#tbl-so-dp .dp-nominal', function () {
        const num = parseDpNominal($(this).val());
        $(this).val(num > 0 ? String(num) : '');
    });
    $(document).on('input', '#tbl-so-dp .dp-nominal', updateTotalDp);
    $(document).on('keydown', '#tbl-so-dp .dp-nominal', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            $(this).val(formatDpNominal(parseDpNominal($(this).val())));
            updateTotalDp();
        }
    });
    $(document).on('blur change', '#tbl-so-dp .dp-nominal', function () {
        $(this).val(formatDpNominal(parseDpNominal($(this).val())));
        updateTotalDp();
    });
    $(document).on('click', '#btn-add-dp', function () {
        addDpRow({ nominal: 0, tgl_dp: getTodayIso(), type_dp: defaultKasBesarId });
    });
    $(document).on('click', '.btn-remove-dp', function () {
        $(this).closest('tr').remove();
        if ($('#tbl-so-dp tbody tr').length === 0) {
            addDpRow({ nominal: 0, tgl_dp: getTodayIso(), type_dp: defaultKasBesarId });
        } else {
            updateTotalDp();
        }
    });
    const inpPengiriman = $('#pengiriman');
    let inpPoWarna1 = $('#po_warna1');
    let inpPoWarna2 = $('#po_warna2');
    let inpPoWarna3 = $('#po_warna3');
    let inpPoWarna4 = $('#po_warna4');
    let inpPoWarna5 = $('#po_warna5');
    let inpPoWarna6 = $('#po_warna6');
    let inpPoWarna7 = $('#po_warna7');
    let inpPoWarna8 = $('#po_warna8');
    let inpPoBarang1 = $('#po_barang1');
    let inpPoBarang2 = $('#po_barang2');
    let inpPoBarang3 = $('#po_barang3');
    let inpPoBarang4 = $('#po_barang4');
    let inpPoBarang5 = $('#po_barang5');
    let inpPoBarang6 = $('#po_barang6');
    let inpPoBarang7 = $('#po_barang7');
    let inpPoBarang8 = $('#po_barang8');

    const fileSalesOrder = $('#fileSalesOrder');
    const fileSalesOrderOld = $('#fileSalesOrderOld');
    const linkFileSalesOrder = $('#linkFileSalesOrder');
    const deskripsiText = $('#deskripsiText');
    const tglSalesOrderText = $('#tglSalesOrderText');
    const buyerText = $('#buyerText');
    const tglDeadlineText = $('#tglDeadlineText');
    const tglDeadlineTextDua = $('#tglDeadlineTextDua');
    const noSalesOrderText = $('#noSalesOrderText');
    const fotoText = $('#fotoText');
    const rowDet = $("#rowDet")

    const isModal = $("#modal-form-add-po");
    const isModalPO = $("#modal-form-po");
    var idSalesOrder = null
    var idSalesOrderDet = null

    const btnSend = $("#btn-send");
    const brcStyle = $("#style_input");
    let qty_ukuran = [];

    const mapping = {
        'po_barang1': 'po_warna1',
        'po_barang2': 'po_warna2',
        'po_barang3': 'po_warna3',
        'po_barang4': 'po_warna4',
        'po_barang5': 'po_warna5',
        'po_barang6': 'po_warna6',
        'po_barang7': 'po_warna7',
        'po_barang8': 'po_warna8',
    };

    $.each(mapping, function (barangId, warnaId) {
        $('#' + barangId).on('change', function () {
            const selectEl = $(this);
            // Ambil data-warna dari option yang dipilih
            const selectedOption = selectEl.find('option:selected');
            const idBarang = selectEl.val();
            const idWarna = selectedOption.attr('data-warna') || selectedOption.data('warna');

            // Validasi: barang dipilih tapi belum punya relasi warna di Master Barang
            if (idBarang && (!idWarna || idWarna == "0" || idWarna == "" || idWarna == "null")) {
                const namaBarang = selectedOption.text();
                Swal.fire({
                    icon: 'warning',
                    title: 'Validasi Relasi Warna',
                    html: `Barang <b>${namaBarang}</b> belum memiliki relasi Warna di Master Barang!<br>Silakan tentukan warna barang terlebih dahulu.`,
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'OK'
                });
                selectEl.val("").trigger("change.select2");
                return false;
            }

            const $warna = $('#' + warnaId);

            if (idWarna) {
                // Set value select2 warna lalu trigger
                $warna.val(idWarna).trigger('change');
            }
        });
    });

    let buttonRowAction = function (cell) {
        let rowData = cell.getRow().getData();
        let fmBtnDelete = "";
        let fmBtnEdit = "";

        if (rowData && rowData.has_trf) {
            fmBtnDelete = `<button type="button" class="btn btn-sm btn-secondary" title='delete' style="opacity:0.8;"><i class="fa fa-lock" title='delete'></i></button>`;
        } else {
            fmBtnDelete = `<button type="button" class="btn btn-sm btn-danger" title='delete'><i class="fa fa-trash" title='delete'></i></button>`;
        }
        fmBtnEdit = ` <button type="button" ${editButton == true ? '' : 'hidden'} class="btn btn-sm btn-warning text-dark" title='edit'><i class="fa fa-edit" title='edit'></i></button>`;
        return fmBtnEdit + " " + fmBtnDelete;
    };

    inpBuyer.on("change", function () {
        let val = $(this).val()
        if (val.length > 0) {
            getSample()
        }
    });

    let dtList = new Tabulator("#dt-list", {
        columns: [
            { formatter: cardFormatter, hozAlign: "center", widthGrow: 1, headerSort: false },
        ],
        locale: 'id',
        layout: 'fitColumns',
        ajaxURL: appUrl("trans/sales-order/list"),
        ajaxConfig: "POST",
        sortMode: "remote",
        filterMode: "remote",
        placeholder: "Tidak ada data",
        height: '1200px',
        ajaxRequesting: function (url, params) {
            params.start = params.size * (params.page - 1);
            params.length = params.size;
            params.id_konsumen = $("#filter_buyer").val();
            params.status = $("#filter_status").val();
            params.from_date = $("#from_date").val();
            params.to_date = $("#to_date").val();
        },
        ajaxResponse: function (url, params, response) {
            let pageSize = dtList.getPageSize();
            let pageNo = dtList.getPage();
            let startRow = (pageSize * (pageNo - 1)) + 1;
            let endRow = response.data.length + startRow - 1;
            if (response.data.length === 0) {
                startRow = 0; endRow = 0;
            }
            let recordsFiltered = parseInt(response.recordsFiltered);
            let recordsTotal = parseInt(response.recordsTotal);

            $("#table-footer .tabulator-startrow").text(startRow);
            $("#table-footer .tabulator-endrow").text(endRow);
            $("#table-footer .tabulator-totalrow").text(recordsFiltered);

            let elTotalFilteredRow = $("#table-footer .tabulator-totalfilteredrow");
            elTotalFilteredRow.text("");
            if (recordsTotal > recordsFiltered) {
                elTotalFilteredRow.text(" (disaring dari " + recordsTotal
                    + " entri keseluruhan)");
            }
            return response;
        },
        footerElement: '<div id="table-footer" class="pull-left tabulator-info">'
            + 'Menampilkan <span class="tabulator-startrow"></span> - <span class="tabulator-endrow"></span> dari '
            + '<span class="tabulator-totalrow"></span> entri<span class="tabulator-totalfilteredrow"></span></div>',
        pagination: true,
        paginationMode: "remote",
        paginationSize: 25,
        paginationButtonCount: 10,
        dataSendParams: {
            sorters: "order"
        },
        selectableRows: false,
    });

    let defColumDet = [
        {
            headerSort: false,
            title: 'Aksi',
            formatter: buttonRowAction,
            width: 100, align: "center", cssClass: "text-center",
            cellClick: function (e, cell) {
                let row = cell.getRow();
                let data_row = row.getData();
                if (e.target.title === 'delete') {
                    if (confirm("Anda yakin akan menghapus data?")) {
                        deleteData(data_row.id)
                        // window.location.replace(baseUrl + "/trans/sales-order/delete/detail" + data_row.id);
                    }
                } else if (e.target.title === 'edit') {
                    getDetailQty(idSalesOrder, data_row.id)
                }
            }
        },
        { headerSort: false, title: "Colour", field: "colour" },
        {
            headerSort: false, title: "Amount", field: "harga_satuan", formatter: "money", formatterParams: {
                decimal: ",",
                thousand: ".",
                symbol: "Rp",  // Simbol mata uang Rupiah
                precision: 0,   // Tidak ada desimal
            }, hozAlign: "right", width: '12%'
        },
    ]
    let dtListDetail = new Tabulator("#dt-detail", {
        pagination: true,
        paginationSize: 10,
        paginationButtonCount: 5,
        columns: defColumDet,
        locale: 'id',
        layout: "fitColumns",
        resizableColumnFit: true,
        placeholder: "Tidak ada data",
    });

    function calculateTotal(row) {
        if (row) {
            let qty = row.qty || 0;
            let harga = row.harga_satuan || 0;
            return qty * harga;
        }
    }

    let buttonQRAction = function (cell) {
        if (cell.getData().qty != null) {
            let fmBtnQRCode = "";
            fmBtnQRCode = ` <button type="button" class="btn btn-sm btn-info" title='qr code'><i class="fa fa-print" title='qr code'></i></button>`;
            return fmBtnQRCode;
        }
    }

    let dtListDetailQty = new Tabulator("#dt-detail-qty", {
        pagination: true,
        paginationSize: 10,
        paginationButtonCount: 5,
        columns: [
            { title: "ID", field: "id", visible: false },
            // {
            //     headerSort: false,  
            //     title: 'Aksi', 
            //     formatter: buttonQRAction,
            //     width: '10%', align: "center", cssClass: "text-center",
            //     cellClick: function(e, cell) {
            //         let row = cell.getRow();
            //         let data_row = row.getData();
            //         if (e.target.title === 'qr code') {
            //             generateQRCode(data_row)
            //         } 
            //     }
            // },
            { headerSort: false, title: "No", formatter: "rownum", cssClass: 'text-center', hozAlign: "center", width: "8%" },
            { headerSort: false, title: "id_ukuran", field: "id_ukuran", cssClass: 'text-center', hozAlign: "center", visible: false },
            { headerSort: false, title: "Ukuran", field: "ukuran", cssClass: 'text-center', hozAlign: "center", width: "18%" },
            { headerSort: false, title: "QTY", field: "qty", cssClass: 'text-center', hozAlign: "center", width: "10%", editor: "number", cellEdited: updateTotal },
            {
                headerSort: false, title: "Price", field: "harga_satuan", formatter: "money", formatterParams: {
                    decimal: ",",
                    thousand: ".",
                    symbol: "Rp",  // Simbol mata uang Rupiah
                    precision: 0,   // Tidak ada desimal
                }, cssClass: 'text-end', hozAlign: "right", width: "32%", editor: "number", cellEdited: updateTotal
            },
            {
                headerSort: false, title: "Total", field: "harga_total", formatter: "money", formatterParams: {
                    decimal: ",",
                    thousand: ".",
                    symbol: "Rp",  // Simbol mata uang Rupiah
                    precision: 0,   // Tidak ada desimal
                }, cssClass: 'text-end', hozAlign: "right", width: "32%"
            },
        ],

        locale: 'id',
        // layout: 'fitColumns',
        placeholder: "Tidak ada data",
        height: '300px',
        pagination: false
    });

    function updateTotal(cell) {
        let row = cell.getRow();
        if (row) {
            let newTotal = calculateTotal(row.getData());
            row.update({ harga_total: newTotal });
        }
    }

    let searchThread = null;
    let elSearch = $("#tb-search");

    if (elSearch != null) {
        // Ambil dari URL dan isi input jika ada
        const urlParams = new URLSearchParams(window.location.search);
        const presetSearch = urlParams.get("search");

        if (presetSearch) {
            elSearch.val(presetSearch);
            dtList.setFilter("", "like", presetSearch);
        }

        elSearch.on("keyup", function (e) {
            if ($(this).val().length < 3 && e.keyCode > 13) {
                return;
            }
            clearTimeout(searchThread);
            searchThread = setTimeout(function () {
                dtList.setFilter("", "like", elSearch.val());
            }, 600);
        });
    }

    $("#btn_filter").on("click", function () {
        dtList.setData();
    });

    $("#filter_buyer, #filter_status").on("change", function () {
        dtList.setData();
    });

    $("#from_date, #to_date").on("change", function () {
        dtList.setData();
    });

    // declarre untuk variable print qr
    const mdlPrint = $("#modal-print-barcode");
    const inpp_foto = $("#fotoPrint");
    const inpp_noSo = $("#noSamplePrint");
    const inpp_deskripsi = $("#deskripsiPrint");
    const inpp_tglSample = $("#tglSamplePrint");
    const inpp_tglDeadline = $("#tglDeadlinePrint");
    const inpp_tglDeadlineDua = $("#tglDeadlinePrintDua");
    const inpp_buyer = $("#buyerPrint");
    const inpp_warna = $("#warnaPrint");
    const inpp_trans = $("#warnaTrans");

    function cardFormatter(cell, formatterParams, onRendered) {
        let data = cell.getRow().getData(); // Ambil data row

        let status = '';
        let aksi = '';
        if (data.status == 'Draft') {
            status = `<i class="fa fa-dot-circle text-muted m-e-6"></i>
                    <span class="f-w-700 text-muted">Draft</span>`;

            aksi = `<button type="button" ${editButton == true ? '' : 'hidden'} class="btn btn-sm btn-warning text-dark edit" data-id="${data.id}"> <i class="fa fa-edit"></i> Edit</button>
                 <button type="button" ${deleteButton == true ? '' : 'hidden'} class="btn btn-sm btn-danger delete" data-id="${data.id}"> <i class="fa fa-trash"></i> Hapus</button>
                 <button type="button" hidden class="btn btn-sm btn-info print" data-id="${data.id}"> <i class="fa fa-print"></i> Cetak</button>`;

        } else if (data.status == 'Closed') {
            status = `<i class="fa fa-lock text-dark m-e-6"></i>
                    <span class="f-w-700 text-dark">Closed</span>`;

            aksi = `<button type="button" class="btn btn-sm btn-outline-success open-so" data-id="${data.id}" data-so="${data.kode_sales_order}" title="Buka kembali Sales Order"><i class="fa fa-unlock"></i> Buka SO</button>
                <button type="button" ${printButton == true ? '' : 'hidden'} class="btn btn-sm btn-info print" data-id="${data.id}"> <i class="fa fa-print"></i> Cetak</button>`;
        } else {
            status = `<i class="fa fa-check-circle text-success m-e-6"></i>
                    <span class="f-w-700 text-success">Approved</span>`;

            aksi = `<button type="button" ${editButton == true ? '' : 'hidden'} class="btn btn-sm btn-warning text-dark edit" data-id="${data.id}"> <i class="fa fa-edit"></i> Edit</button>
                <button type="button" class="btn btn-sm btn-dark close-so" data-id="${data.id}" data-so="${data.kode_sales_order}" title="Tutup / Close Sales Order"><i class="fa fa-lock"></i> Close SO</button>
                <button type="button" ${deleteButton == true ? '' : 'hidden'} class="btn btn-sm btn-danger delete" data-id="${data.id}"> <i class="fa fa-trash"></i> Hapus</button>
                <button type="button" ${printButton == true ? '' : 'hidden'} class="btn btn-sm btn-info print" data-id="${data.id}"> <i class="fa fa-print"></i> Cetak</button>`;
        }

        // HTML Card Layout
        var cardHtml = `<div class="card shadow-sm">
                  <div class="card-header">
                    <div class="row">
                      <div class="col-sm-6 text-start">
                          ${aksi}
                      </div>
                      <div class="col-sm-6">
                        <div class="d-flex justify-content-end" style="column-gap: 8px;">

                          <div class="card m-y-0 cursor-pointer">
                            <div class="card-body p-y-4">
                              <div class="d-flex justify-content-start align-items-center f-s-11">
                                `
            + status +
            `
                              </div>
                            </div>
                          </div>

                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="card-body">
                    <div class="row">
                      <div class="col-sm-3 text-start">
                        <h6 class="f-w-700 m-b-6">${data.kode_sales_order}</h6>
                        <p class="f-w-500 m-y-0">${data.style}</p>
                        <p class="f-w-500 m-y-0">${data.deskripsi}</p>
                        <hr class="m-y-8" />
                        <p class="m-y-0"><i class="fa fa-calendar-day f-s-11"></i>&nbsp; ${formatterDate(data.tgl_transaksi)}</p>
                        <p class="m-y-0"><i class="fa fa-calendar-week f-s-11"></i>&nbsp; <em>Deadline: ${formatterDate(data.tgl_deadline)}</em></p>
                        <p class="m-y-0"><i class="fa fa-calendar-week f-s-11"></i>&nbsp; <em>Deadline 2: ${data.tgl_deadline_dua ? formatterDate(data.tgl_deadline_dua) : '-'}</em></p>
                        <p class="m-t-8 badge bg-secondary d-inline-block"><i class="fa fa-user f-s-11"></i>&nbsp; ${data.nama}</p>
                        <a class="hover-zoom-rotate" href="${data.file_gambar}" target="_blank"><img class="m-t-0 d-block object-fit-cover rounded" src="${data.file_gambar}" alt="Foto Sample" width="160px" height="90px" /></a>
                      </div>
                      <div class="col-sm-9">
                           <div id="dt-list-detail-${data.id}" class="table-responsive table-striped"></div>
                      </div>
                    </div>
                  </div>
                </div>`;

        // declarre untuk variable print qr
        const print_btn = () => {
            let btn = `<button type="button" class="btn btn-sm btn-info" data-bs-toggle="modalz" title="print-warna"> <i class="fa fa-print" title="print-warna"></i></button>`;
            return btn
        }

        onRendered(() => {

            const editEl = document.querySelector(`.edit[data-id='${data.id}']`);
            if (editEl) {
                editEl.addEventListener('click', () => {
                    fileSalesOrder.val('');
                    linkFileSalesOrder.attr('src', "");
                    getDetail(data.id);
                });
            }

            const printEl = document.querySelector(`.print[data-id='${data.id}']`);
            if (printEl) {
                printEl.addEventListener('click', () => {
                    window.open(`${baseUrl}/trans/sales-order/print/${data.id}`, "_blank");
                });
            }

            const deleteEl = document.querySelector(`.delete[data-id='${data.id}']`);
            if (deleteEl) {
                deleteEl.addEventListener('click', () => {
                    Swal.fire({
                        title: 'Hapus Data?',
                        text: 'Data yang dihapus tidak dapat dikembalikan!',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Ya, Hapus!',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            $.ajax({
                                url: baseUrl + "/trans/sales-order/delete/list/" + data.id,
                                type: 'GET',
                                dataType: 'json',
                                success: function (res) {
                                    if (res && res.status) {
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Berhasil',
                                            text: res.message,
                                            timer: 1800,
                                            showConfirmButton: false
                                        });
                                        dtList.setData();
                                    } else {
                                        Swal.fire({
                                            icon: 'warning',
                                            title: 'Tidak Dapat Dihapus',
                                            text: (res && res.message) ? res.message : 'Gagal menghapus Sales Order.'
                                        });
                                    }
                                },
                                error: function () {
                                    Swal.fire({ icon: 'error', title: 'Error', text: 'Terjadi kesalahan saat menghapus Sales Order.' });
                                }
                            });
                        }
                    });
                });
            }

            const closeSoEl = document.querySelector(`.close-so[data-id='${data.id}']`);
            if (closeSoEl) {
                closeSoEl.addEventListener('click', () => {
                    Swal.fire({
                        title: `Tutup Sales Order?`,
                        html: `Apakah Anda yakin ingin menutup <b>${data.kode_sales_order}</b>?<br><small class="text-muted">SO yang ditutup tidak akan dapat direferensikan lagi ke Work Order, Transfer, maupun Delivery Order.</small>`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#212529',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: '<i class="fa fa-lock"></i> Ya, Tutup SO!',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            $.ajax({
                                url: `${baseUrl}/trans/sales-order/set-status`,
                                type: 'POST',
                                data: { id: data.id, status: 3 },
                                dataType: 'json',
                                success: function (res) {
                                    if (res.status) {
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Berhasil',
                                            text: res.message,
                                            timer: 1500,
                                            showConfirmButton: false
                                        });
                                        dtList.setData();
                                    } else {
                                        Swal.fire('Gagal', res.message, 'error');
                                    }
                                },
                                error: function () {
                                    Swal.fire('Error', 'Terjadi kesalahan sistem', 'error');
                                }
                            });
                        }
                    });
                });
            }

            const openSoEl = document.querySelector(`.open-so[data-id='${data.id}']`);
            if (openSoEl) {
                openSoEl.addEventListener('click', () => {
                    Swal.fire({
                        title: `Buka Kembali Sales Order?`,
                        html: `Apakah Anda ingin membuka kembali <b>${data.kode_sales_order}</b>?<br><small class="text-muted">Status SO akan kembali menjadi Approved dan dapat digunakan kembali.</small>`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#198754',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: '<i class="fa fa-unlock"></i> Ya, Buka SO!',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            $.ajax({
                                url: `${baseUrl}/trans/sales-order/set-status`,
                                type: 'POST',
                                data: { id: data.id, status: 2 },
                                dataType: 'json',
                                success: function (res) {
                                    if (res.status) {
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Berhasil',
                                            text: res.message,
                                            timer: 1500,
                                            showConfirmButton: false
                                        });
                                        dtList.setData();
                                    } else {
                                        Swal.fire('Gagal', res.message, 'error');
                                    }
                                },
                                error: function () {
                                    Swal.fire('Error', 'Terjadi kesalahan sistem', 'error');
                                }
                            });
                        }
                    });
                });
            }

            let isColumn = [
                { headerSort: false, title: "No", field: "no", width: "5%" },
                // {headerSort: false,  title:"QR", width:"7%", formatter: print_btn, visible: (USER_ROLE == 1 || USER_ROLE == 2),
                //     cellClick: function(e, cell) {
                //         let row = cell.getRow();
                //         let data_row = row.getData();
                //         if (e.target.title === 'print-warna') {
                //             qty_ukuran = [];
                //             const inpp_slcUkuran = $("#print_slc_ukuran");
                //             const inpp_qty       = $("#print_qty");
                //             const inpp_qtyp      = $("#print_qtyp");
                //             const allowed = data.key_ukuran.map(x => x.key_ukuran); // ambil semua kode_ukuran
                //             const select = document.getElementById('print_slc_ukuran');

                //             select.querySelectorAll('option').forEach(opt => {
                //                 if (opt.value === '' || allowed.includes(opt.value)) {
                //                     opt.hidden = false; // tampilkan kalau cocok
                //                     if (opt.value == 'all') {
                //                         qty_ukuran[opt.value] = data_row["all_"]
                //                     }
                //                     else {
                //                         qty_ukuran[opt.value] = data_row[opt.value]
                //                     }
                //                 } else {
                //                     opt.hidden = true; // sembunyikan kalau tidak ada di daftar
                //                 }
                //             });
                //             // inpp_slcUkuran
                //             inpp_qty.val(1)
                //             inpp_qtyp.val(1)

                //             inpp_foto.attr('src', data.file_gambar);
                //             inpp_noSo.html(data.kode_sales_order)
                //             inpp_deskripsi.html(data.deskripsi);
                //             inpp_warna.html(data_row.colordasar);
                //             inpp_tglSample.html(formatterDate(data.tgl_transaksi))
                //             inpp_tglDeadline.html(formatterDate(data.tgl_deadline))
                //             inpp_tglDeadlineDua.html(data.tgl_deadline_dua? formatterDate(data.tgl_deadline_dua) : '-')

                //             brcStyle.val(data.style)
                //             inpp_buyer.html(data.nama)

                //             setTimeout(() => {
                //                 inpp_trans.html(data_row.id);
                //                 mdlPrint.modal("show");
                //             }, 500);
                //         } 
                //     }
                // },
                // {headerSort: false, cssClass: 'text-start', title:"Colour", field:"colordasar"}
                { headerSort: false, cssClass: 'text-start', title: "Colour", field: "colour" }
            ]

            let total = 0;
            for (const el of data.key_ukuran) {
                const isKey = (el.key_ukuran == 'all') ? 'all_' : el.key_ukuran
                // total += isKey;
                isColumn.push({
                    headerSort: false,
                    title: el.kode_ukuran,
                    field: isKey,
                    cssClass: "text-center",
                    hozAlign: "center",
                    width: "7%",
                    // bottomCalc: "sum", // Menambahkan kalkulasi sum di bagian bawah kolom
                    // bottomCalcFormatter: "money", // Format hasil kalkulasi sebagai uang
                    // bottomCalcFormatterParams: {
                    //     decimal: ",",
                    //     thousand: ".",
                    //     symbol: "", // Simbol mata uang Rupiah
                    //     precision: 0 // Tidak ada desimal
                    // }
                });
            }

            // Simpan list key_ukuran global
            let ukuranKeys = data.key_ukuran; // global

            isColumn.push({
                headerSort: false,
                cssClass: "text-center",
                title: "Total",
                field: "total",
                hozAlign: "center",
                width: "7%",
                mutator: function (value, data, type, params, component) {
                    let total = 0;
                    for (const el of ukuranKeys) {
                        const isKey = (el.key_ukuran == 'all') ? 'all_' : el.key_ukuran;
                        total += parseFloat(data[isKey] || 0);
                    }
                    return total;
                },
                bottomCalc: function (values, data, calcParams) {
                    return values.reduce((sum, val) => sum + parseFloat(val || 0), 0);
                },
                bottomCalcFormatter: "money",
                bottomCalcFormatterParams: {
                    decimal: ",",
                    thousand: ".",
                    symbol: "",
                    precision: 0
                }
            });

            isColumn.push(
                {
                    headerSort: false, cssClass: 'text-center', title: "Amount", field: "total_harga", formatter: "money",
                    formatterParams: {
                        decimal: ",",
                        thousand: ".",
                        symbol: "Rp",  // Simbol mata uang Rupiah
                        precision: 0,   // Tidak ada desimal
                    },
                    bottomCalc: "sum", // Menambahkan kalkulasi sum di bagian bawah kolom
                    bottomCalcFormatter: "money", // Format hasil kalkulasi sebagai uang
                    bottomCalcFormatterParams: {
                        decimal: ",",
                        thousand: ".",
                        symbol: "Rp", // Simbol mata uang Rupiah
                        precision: 0 // Tidak ada desimal
                    },
                    hozAlign: "right", cssClass: 'text-end', width: "15%"
                })

            new Tabulator(`#dt-list-detail-${data.id}`, {
                data: data.detail,
                layout: "fitColumns",
                resizableColumnFit: true,
                // pagination: true, 
                // paginationSize: 10,
                // paginationButtonCount: 5,
                columns: isColumn,
            });
        });

        return cardHtml; // Return HTML Card
    }

    $("#print_slc_ukuran").change(function () {
        let selectedUkuran = $(this).val();
        $("#print_qty").val(qty_ukuran[selectedUkuran])
    });

    $("#btn-add").on("click", function () {
        let today = new Date().toISOString().split('T')[0];
        inpData.val("")
        linkFileSalesOrder.attr('src', "")
        inpNoSalesOrder.val("")
        fileSalesOrderOld.val("")
        fileSalesOrder.val("")
        inpDeskripsi.val("")
        inpBuyer.val("").trigger("change")
        inpTglTransaksi.val(formatterDate(today))
        inpTglDeadline.val("")
        inpTglDeadlineDua.val("")
        inpKetSalesOrder.val("")
        inpStyle.val("")
        inpRefPo.val("")
        inprepeat.val(0)
        inpSample.val("").trigger("change")
        setTimeout(() => {
            renderDpRows([]);
        }, 300);
        inpPengiriman.val("0").trigger("change");
        rowDet.hide()
        btnSend.hide()
        isModal.modal("show");
    });

    $("#btn-add-detail").on("click", function () {
        idSalesOrder = inpData.val()
        idSalesOrderDet = null
        inpPoWarna1.val('').trigger('change');
        inpPoWarna2.val('').trigger('change');
        inpPoWarna3.val('').trigger('change');
        inpPoWarna4.val('').trigger('change');
        inpPoWarna5.val('').trigger('change');
        inpPoWarna6.val('').trigger('change');
        inpPoWarna7.val('').trigger('change');
        inpPoWarna8.val('').trigger('change');
        inpPoBarang1.val('').trigger('change');
        inpPoBarang2.val('').trigger('change');
        inpPoBarang3.val('').trigger('change');
        inpPoBarang4.val('').trigger('change');
        inpPoBarang5.val('').trigger('change');
        inpPoBarang6.val('').trigger('change');
        inpPoBarang7.val('').trigger('change');
        inpPoBarang8.val('').trigger('change');
        getDetailQty(inpData.val(), 0)
    });

    $("#btn-save").on("click", function (e) {
        e.preventDefault()
        simpanData(0)
    });

    $("#btn-send").on("click", function (e) {
        e.preventDefault()
        simpanData(1)
    });


    $("#btn-save-detail").on("click", function (e) {
        e.preventDefault()
        simpanDataDetail()
    });

    function formatterDate($date) {
        let newDate = new Date($date);
        const options = { day: '2-digit', month: 'long', year: 'numeric' };
        const formattedDate = newDate.toLocaleDateString('id-ID', options);
        return formattedDate
    }

    function formatLocaleDate(localeDate) {
        if (!localeDate) return '';
        const raw = String(localeDate).trim();
        if (/^\d{4}-\d{2}-\d{2}$/.test(raw)) return raw;

        const dmyMatch = raw.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/);
        if (dmyMatch) {
            return `${dmyMatch[3]}-${dmyMatch[2].padStart(2, '0')}-${dmyMatch[1].padStart(2, '0')}`;
        }

        const months = {
            "januari": "01", "january": "01", "jan": "01",
            "februari": "02", "february": "02", "feb": "02",
            "maret": "03", "march": "03", "mar": "03",
            "april": "04", "apr": "04",
            "mei": "05", "may": "05",
            "juni": "06", "june": "06", "jun": "06",
            "juli": "07", "july": "07", "jul": "07",
            "agustus": "08", "august": "08", "agt": "08", "aug": "08",
            "september": "09", "sep": "09", "sept": "09",
            "oktober": "10", "october": "10", "okt": "10", "oct": "10",
            "november": "11", "nov": "11",
            "desember": "12", "december": "12", "des": "12", "dec": "12"
        };

        const parts = raw.split(/\s+/);
        if (parts.length < 3) return '';
        const day = parts[0].padStart(2, '0');
        const month = months[parts[1].toLowerCase()];
        const year = parts[2];
        if (!month || !/^\d{4}$/.test(year) || !/^\d{2}$/.test(day)) return '';

        return `${year}-${month}-${day}`;
    }

    function getDetail(id) {
        $.ajax({
            url: appUrl(`trans/sales-order/detail/${id}`),
            type: 'GET',
            dataType: 'json',
            beforeSend: function () {
                Swal.fire({
                    title: 'Loading...',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    onBeforeOpen: () => {
                        Swal.showLoading();
                    }
                });
            },
            success: function (data) {
                idSalesOrder = id
                rowDet.show()
                inpData.val(data.id)
                inpDeskripsi.val(data.deskripsi)
                inpNoSalesOrder.val(data.kode_sales_order)
                fileSalesOrderOld.val(data.gambar_id)
                inpKetSalesOrder.val(data.keterangan)
                inpStyle.val(data.stylex)
                inpRefPo.val(data.ref_po)
                inprepeat.val(data.style_cnt_order).trigger("change");

                setTimeout(() => {
                    inpBuyer.val(data.id_konsumen).trigger('change')
                    setTimeout(() => {
                        inpTglDeadline.val(formatterDate(data.tgl_deadline))
                        inpTglDeadlineDua.val(data.tgl_deadline_dua != null ? formatterDate(data.tgl_deadline_dua) : null)
                        inpTglTransaksi.val(formatterDate(data.tgl_transaksi))
                        Swal.close();
                        setTimeout(() => {
                            inpSample.attr('value', data.id_sample);
                            inpSample.val(data.id_sample).trigger("change");
                            inpPengiriman.val(data.pengiriman).trigger("change");
                            let dpArr = Array.isArray(data.dp_list) ? data.dp_list : [];
                            if (dpArr.length === 0) {
                                if (parseFloat(data.uang_dp) > 0 || data.tgl_dp) {
                                    dpArr.push({ nominal: data.uang_dp || 0, tgl_dp: data.tgl_dp, type_dp: data.type_dp });
                                }
                                if (parseFloat(data.uang_dp_2) > 0 || data.tgl_dp_2) {
                                    dpArr.push({ nominal: data.uang_dp_2 || 0, tgl_dp: data.tgl_dp_2, type_dp: data.type_dp_2 });
                                }
                            }
                            renderDpRows(dpArr);
                        }, 1000);
                    }, 2000);
                }, 1000);

                if (data.file_gambar) {
                    fileSalesOrderOld.val(data.gambar_id)
                    linkFileSalesOrder.removeClass("d-none")
                    linkFileSalesOrder.attr('src', data.file_gambar)
                }

                setColumDetailData(data)


                if (data.status == 'Draft') {
                    btnSend.show()
                } else {
                    btnSend.hide()
                }

                isModal.modal("show");


            },
            error: function (xhr, status, error) {
                Swal.close();
                console.error('Error fetching data:', error);
            }
        });
    }

    function setColumDetailData(data) {
        let newColumn = [
            {
                headerSort: false,
                title: 'Aksi',
                formatter: buttonRowAction,
                width: 100, align: "center", cssClass: "text-center",
                cellClick: function (e, cell) {
                    let row = cell.getRow();
                    let data_row = row.getData();
                    if (e.target.title === 'delete') {
                        if (data_row.has_trf) {
                            let codes = (data_row.trf_codes || []).join(', ');
                            Swal.fire({
                                icon: 'warning',
                                title: 'Item Terikat Transfer',
                                html: `Item ini tidak dapat dihapus karena sudah ada transfer aktif:<br><b class="text-danger">${codes}</b><br><br><span class="text-dark">Silakan batalkan/cancel transfer terlebih dahulu jika ingin menghapus item ini.</span>`,
                                confirmButtonText: 'Mengerti'
                            });
                            return;
                        }
                        if (confirm("Anda yakin akan menghapus data?")) {
                            deleteData(data_row.id)
                            // window.location.replace(baseUrl + "/trans/sales-order/delete/detail" + data_row.id);
                        }
                    } else if (e.target.title === 'edit') {
                        getDetailQty(idSalesOrder, data_row.id)
                    }
                }
            },
            { 
                headerSort: false, 
                title: "Colour", 
                field: "colour",
                formatter: function (cell) {
                    let d = cell.getRow().getData();
                    let val = cell.getValue() || '';
                    if (d.has_trf && d.trf_codes && d.trf_codes.length > 0) {
                        return `${val} <span class="badge bg-warning text-dark ml-1" title="Transfer aktif: ${d.trf_codes.join(', ')}"><i class="fa fa-truck"></i> TRF (${d.trf_codes.length})</span>`;
                    }
                    return val;
                }
            },
        ]

        const dataCol = data.key_ukuran

        for (const el of dataCol) {
            const isKey = (el.key_ukuran == 'all') ? 'all_' : el.key_ukuran
            newColumn.push({ headerSort: false, title: el.kode_ukuran, field: isKey, cssClass: "text-center", hozAlign: "center", width: "7%" })
        }

        // last column 
        newColumn.push(
            {
                headerSort: false, title: "Amount", field: "total_harga", formatter: "money",
                formatterParams: {
                    decimal: ",",
                    thousand: ".",
                    symbol: "Rp",  // Simbol mata uang Rupiah
                    precision: 0,   // Tidak ada desimal
                },
                hozAlign: "right", width: '15%'
            }
        )

        setTimeout(() => {
            dtListDetail.setColumns(newColumn);
            dtListDetail.setData(data.detail)
            dtListDetail.redraw(true)
        }, 500);
    }

    function getDetailQty(id, idDet) {
        $.ajax({
            url: appUrl(`trans/sales-order/detail-qty/${id}/${idDet}`),
            type: 'GET',
            dataType: 'json',
            beforeSend: function () {
                Swal.fire({
                    title: 'Loading...',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    onBeforeOpen: () => {
                        Swal.showLoading();
                    }
                });
            },
            success: function (data) {
                Swal.close();
                isModal.modal("hide")
                noSalesOrderText.html(data.kode_sales_order)
                deskripsiText.html(data.deskripsi)
                tglSalesOrderText.html(`<i class="fa fa-calendar-day f-s-11"></i>&nbsp; ${formatterDate(data.tgl_transaksi)}`)
                buyerText.html(`<i class="fa fa-user f-s-11"></i>&nbsp; ${data.nama}`)
                fotoText.attr("src", data.file_gambar)
                tglDeadlineText.html(`<i class="fa fa-calendar-week f-s-11"></i>&nbsp; <em>Deadline: ${formatterDate(data.tgl_deadline)}</em>`)
                tglDeadlineTextDua.html(`<i class="fa fa-calendar-week f-s-11"></i>&nbsp; <em>Deadline 2: ${data.tgl_deadline_dua ? formatterDate(data.tgl_deadline_dua) : '-'}</em>`)

                // Tampilkan notifikasi transfer dan proteksi kunci warna jika item terikat transfer aktif
                let $trfContainer = $('#container-trf-alert');
                let hasTrf = data.trf_info && data.trf_info.has_trf;
                if (hasTrf) {
                    let trfCodes = (data.trf_info.trf_codes || []).join(', ');
                    let totalTrfQty = data.trf_info.total_trf_qty || 0;
                    $trfContainer.html(`
                        <div class="alert alert-warning d-flex align-items-start p-3 mb-3" style="border-left: 4px solid #f59e0b; background-color: #fffbeb;" role="alert">
                            <i class="fa fa-exclamation-triangle fa-2x text-warning me-3 mt-1"></i>
                            <div>
                                <h6 class="alert-heading font-weight-bold text-dark mb-1"><i class="fa fa-truck"></i> Perhatian: Item ini memiliki transfer aktif!</h6>
                                <p class="mb-1 text-dark">Nomor Transfer: <strong class="badge bg-primary text-white" style="font-size:0.9rem;">${trfCodes}</strong> (Total Transfer: <b>${totalTrfQty}</b> pcs).</p>
                                <p class="mb-0 text-danger font-weight-bold" style="font-size:0.9rem;">
                                    <i class="fa fa-lock"></i> Komposisi item benang/warna dikunci dan tidak dapat diubah. Silakan batalkan/cancel transfer terlebih dahulu jika ingin merubah item ini.<br>
                                    <span class="text-success"><i class="fa fa-check-circle"></i> Anda tetap diperbolehkan merubah Qty ukuran pada tabel di bawah.</span>
                                </p>
                            </div>
                        </div>
                    `);
                } else {
                    $trfContainer.empty();
                }

                if (data.detail) {
                    idSalesOrderDet = data.detail.id;
                    for (let i = 1; i <= 8; i++) {
                        let wVal = data.detail['id_warna_' + i];
                        let bVal = data.detail['id_barang_' + i];
                        let $wEl = $('#po_warna' + i);
                        let $bEl = $('#po_barang' + i);

                        if (wVal) {
                            $wEl.val(String(wVal)).trigger('change');
                        } else {
                            $wEl.val('').trigger('change');
                        }

                        if (bVal) {
                            $bEl.val(String(bVal)).trigger('change');
                        } else {
                            $bEl.val('').trigger('change');
                        }

                        $wEl.prop('disabled', hasTrf);
                        $bEl.prop('disabled', hasTrf);
                    }
                }

                dtListDetailQty.setData(data.detailUkuran);
                isModalPO.modal("show");
                setTimeout(() => {
                    if (data.detail) {
                        for (let i = 1; i <= 8; i++) {
                            let bVal = data.detail['id_barang_' + i];
                            let wVal = data.detail['id_warna_' + i];
                            if (bVal) {
                                $('#po_barang' + i).val(String(bVal)).trigger('change');
                            }
                            if (wVal) {
                                $('#po_warna' + i).val(String(wVal)).trigger('change');
                            }
                            $('#po_warna' + i).prop('disabled', hasTrf);
                            $('#po_barang' + i).prop('disabled', hasTrf);
                        }
                    }
                    dtListDetailQty.redraw(true);
                }, 250);
            },
            error: function (xhr, status, error) {
                Swal.close();
                console.error('Error fetching data:', error);
            }
        });
    }


    function deleteData(id) {
        $.ajax({
            type: 'POST',
            url: appUrl(`trans/sales-order/delete/detail/${id}`),
            dataType: 'json',
            beforeSend: function () {
                Swal.fire({
                    title: 'Loading...',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    onBeforeOpen: () => {
                        Swal.showLoading();
                    }
                });
            },
            success: function (response) {

                if (response.status == true) {
                    Swal.fire({
                        text: response.message,
                        icon: 'success',
                        showConfirmButton: false,
                        timer: 2000
                    });
                    getDetail(idSalesOrder)
                    dtList.setData()
                    Swal.close();

                } else {
                    Swal.fire({
                        text: response.message,
                        icon: 'error',
                        showConfirmButton: false,
                        timer: 2000
                    });
                }
            },
            error: function (e) {
                let msg = e.responseJSON.message;
                Swal.close();

                Swal.fire({
                    text: msg,
                    icon: 'error',
                    showConfirmButton: false,
                    timer: 2000
                });
            },
        });

    }

    function simpanData(send) {

        let validation = true
        // if(inpNoSalesOrder.val().length == 0) validation = false
        if (inpDeskripsi.val().length == 0) validation = false
        if (inpBuyer.val().length == 0) validation = false
        if (inpTglDeadline.val().length == 0) validation = false
        // if(inpTglDeadlineDua.val().length == 0) validation = false
        if (inpTglTransaksi.val().length == 0) validation = false
        // if(fileSalesOrder[0].files[0] == undefined) validation = false

        if (validation) {
            var formData = new FormData();
            formData.append("id", inpData.val());
            formData.append("noSalesOrder", inpNoSalesOrder.val());
            formData.append("deskripsi", inpDeskripsi.val());
            formData.append("fileSalesOrder", fileSalesOrder[0].files[0]);
            formData.append("fileIdSalesOrderOld", fileSalesOrderOld.val());
            formData.append("idKonsumen", inpBuyer.val());
            formData.append("tglDeadline", formatLocaleDate(inpTglDeadline.val()));
            formData.append("tglDeadlineDua", inpTglDeadlineDua.val() != '' ? formatLocaleDate(inpTglDeadlineDua.val()) : '');
            formData.append("tglTransaksi", formatLocaleDate(inpTglTransaksi.val()));
            formData.append("keterangan", inpKetSalesOrder.val());
            formData.append("samples", inpSample.val())
            const dpRows = collectDpRows();
            const totalDp = dpRows.reduce((s, r) => s + (parseFloat(r.nominal) || 0), 0);
            formData.append("dp_list", JSON.stringify(dpRows));
            formData.append("uang_dp", totalDp);
            formData.append("uang_dp_2", 0);
            formData.append("pengiriman", inpPengiriman.val());
            formData.append("tgl_dp", dpRows[0] ? dpRows[0].tgl_dp : '');
            formData.append("type_dp", dpRows[0] ? dpRows[0].type_dp : '');
            formData.append("tgl_dp_2", '');
            formData.append("type_dp_2", '');
            formData.append("style", inpStyle.val());
            formData.append("ref_po", inpRefPo.val());
            formData.append("repeat", inprepeat.val());
            formData.append("submit_data", send);

            $.ajax({
                type: 'POST',
                url: appUrl('trans/sales-order/save'),
                data: formData,
                processData: false,  // Jangan ubah data menjadi string
                contentType: false,  // Agar jQuery tidak mengatur tipe konten
                beforeSend: function () {
                    Swal.fire({
                        title: 'Loading...',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        onBeforeOpen: () => {
                            Swal.showLoading();
                        }
                    });
                },
                success: function (response) {

                    if (response.status == true) {
                        Swal.fire({
                            text: response.message,
                            icon: 'success',
                            showConfirmButton: false,
                            timer: 2000
                        });
                        dtList.setData()
                        Swal.close();
                        isModal.modal("hide");
                    } else {
                        Swal.fire({
                            text: response.message,
                            icon: 'error',
                            showConfirmButton: false,
                            timer: 2000
                        });
                    }
                },
                error: function (e) {
                    let msg = e.responseJSON.message;
                    Swal.close();

                    Swal.fire({
                        text: msg,
                        icon: 'error',
                        showConfirmButton: false,
                        timer: 2000
                    });
                },
            });
        } else {
            Swal.fire({
                text: "Lengkapi isian pada form !",
                icon: 'warning',
                showConfirmButton: false,
                timer: 2000
            });
        }
    }

    function simpanDataDetail() {
        if (inpPoBarang1.val() == "") {
            return Swal.fire({
                text: "Barang 1 Belum terpilih!",
                icon: 'warning',
                showConfirmButton: false,
                timer: 2000
            });
        }
        let dataUkuran = dtListDetailQty.getData().filter(x => (x.qty && (x.harga_satuan || x.harga_satuan === 0)) || (x.qty == 0 || x.qty == '0'));
        if (dataUkuran.length == 0) {
            return Swal.fire({
                text: "Ukuran Minimal satu harus diisi",
                icon: 'warning',
                showConfirmButton: false,
                timer: 2000
            });
        }

        $.ajax({
            type: 'POST',
            url: appUrl('trans/sales-order/save-detail'),
            data: {
                barang1: inpPoBarang1.val(),
                barang2: inpPoBarang2.val(),
                barang3: inpPoBarang3.val(),
                barang4: inpPoBarang4.val(),
                barang5: inpPoBarang5.val(),
                barang6: inpPoBarang6.val(),
                barang7: inpPoBarang7.val(),
                barang8: inpPoBarang8.val(),
                dataUkuran: dataUkuran,
                idSalesOrder: idSalesOrder,
                idSalesOrderDet: idSalesOrderDet,
            },
            dataType: "json",
            beforeSend: function () {
                Swal.fire({
                    title: 'Loading...',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    onBeforeOpen: () => {
                        Swal.showLoading();
                    }
                });
            },
            success: function (response) {

                if (response.status == true) {
                    Swal.fire({
                        text: response.message,
                        icon: 'success',
                        showConfirmButton: false,
                        timer: 2000
                    });
                    Swal.close();
                    getDetail(idSalesOrder)
                    isModalPO.modal("hide");
                } else {
                    Swal.fire({
                        html: response.message,
                        icon: 'error',
                        showConfirmButton: false,
                        timer: 4000
                    });
                }
            },
            error: function (e) {
                let msg = e.responseJSON.message;
                Swal.close();

                Swal.fire({
                    html: msg,
                    icon: 'error',
                    showConfirmButton: false,
                    timer: 4000
                });
            },
        });

    }

    var isSampleData = [];
    let inpSample = $("#select_samples")

    function getSample() {
        $.ajax({
            url: appUrl('trans/sales-order/getSample'), // point to server-side controller method
            dataType: "json", // what to expect back from the server
            type: "post",
            beforeSend: function () {
                Swal.fire({
                    title: 'Loading...',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    onBeforeOpen: () => {
                        Swal.showLoading();
                    }
                });
            },
            data: {
                'buyers': inpBuyer.val(),
            },
            success: function (res) {
                Swal.close();
                inpSample.empty()
                if (res.status) {
                    isSampleData = res.data
                    inpSample.append($("<option></option>").attr("value", 0).text("- Pilih Sample -"));
                    $.each(isSampleData, function (key, value) {
                        inpSample.append($("<option></option>").attr("value", value.id).text(value.kode_sample + " : " + value.style));
                    });

                    if (inpData.val().length == 0) {
                        // inpTglTransaksi.datepicker('setDate', isSampleData[0].tgl_transaksi); //.val(changeTgl(isSampleData[0].tgl_transaksi))
                        // inpTglDeadline.datepicker('setDate', isSampleData[0].tgl_deadline); //.val(changeTgl(isSampleData[0].tgl_transaksi))
                        // // inpTglDeadline.val(changeTgl(isSampleData[0].tgl_deadline))
                        // inpKetSalesOrder.val(isSampleData[0].deskripsi)
                        // inpDeskripsi.val(isSampleData[0].deskripsi)
                    } else {
                        setTimeout(() => {
                            inpSample.attr('value') != undefined ? inpSample.val(inpSample.attr('value')).trigger('change') : ''
                        }, 500);
                    }


                } else {
                    console.log(res.message)
                }
            },
            error: function (res) {
                let msg = res.responseJSON.message;
                Swal.close();
            },
        });
    }

    function changeTgl(tgl) {
        let splits = tgl.split('-');

        return splits[2] + '-' + splits[1] + '-' + splits[0]
    }

    inpSample.on("change", function () {
        let val = $(this).val()
        $(this).val(val)
        let isin = isSampleData.filter((isi) => val == isi.id);
        if (isin.length > 0) {
            let currentSoId = inpData.val();
            if (currentSoId.length == 0) {
                setTimeout(() => {
                    inpTglTransaksi.val("")
                    inpTglDeadline.val("")
                    inpTglDeadlineDua.val("")
                    let tglTr = isin[0].tgl_transaksi.split('-')
                    let tglTransaksi = tglTr['2'] + '-' + tglTr['1'] + '-' + tglTr['0']
                    let tglD = isin[0].tgl_deadline.split('-')
                    let tglDead = tglD['2'] + '-' + tglD['1'] + '-' + tglD['0']
                    inpStyle.val(isin[0].style)
                    inprepeat.val(isin[0].style_cnt_order);
                    setTimeout(() => {
                        inpTglDeadline.val(formatterDate(isin[0].tgl_deadline))
                        inpTglTransaksi.val(formatterDate(isin[0].tgl_transaksi))
                    }, 600);
                    inpKetSalesOrder.val(isin[0].deskripsi)
                    inpDeskripsi.val(isin[0].deskripsi)
                }, 500);
            }

            // Fetch sample colors with 0 QTY for new items or preserved QTY for edit items
            $.ajax({
                url: appUrl(`trans/sales-order/view?kodeOrder=${isin[0].kode_sample}&soId=${currentSoId}`),
                type: 'GET',
                dataType: 'json',
                success: function (res) {
                    if (res.data && res.data.length > 0) {
                        rowDet.show();
                        setColumDetailData({ detail: res.data, key_ukuran: res.ukuran });
                    }
                }
            });
        }
    });

    function generateQRCode(data) {
        $.ajax({
            type: 'POST',
            url: appUrl('trans/sales-order/generate'),
            data: { data: JSON.stringify(data) },
            dataType: "json",
            beforeSend: function () {
                Swal.fire({
                    title: 'Loading...',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    onBeforeOpen: () => {
                        Swal.showLoading();
                    }
                });
            },
            success: function (response) {

                if (response.status == true) {
                    Swal.fire({
                        text: response.message,
                        icon: 'success',
                        showConfirmButton: false,
                        timer: 2000
                    });
                    const blob = base64ToBlob(response.file_base64, 'image/png');
                    const url = URL.createObjectURL(blob);
                    const downloadLink = document.createElement('a');
                    downloadLink.href = url;
                    downloadLink.download = response.file_name;

                    downloadLink.click();

                    URL.revokeObjectURL(url);
                    Swal.close();

                } else {
                    Swal.fire({
                        text: response.message,
                        icon: 'error',
                        showConfirmButton: false,
                        timer: 2000
                    });
                }
            },
            error: function (e) {
                let msg = e.responseJSON.message;
                Swal.close();

                Swal.fire({
                    text: msg,
                    icon: 'error',
                    showConfirmButton: false,
                    timer: 2000
                });
            },
        });
    }

    $("#btn-cetak-print").on('click', function (e) {
        e.preventDefault()

        //   const inpp_slcWarna = $("#print_slc_warna");
        const inpp_slcUkuran = $("#print_slc_ukuran");
        const inpp_qty = $("#print_qty");
        const inpp_qtyp = $("#print_qtyp");

        // mdlPrint
        const dt_noSample = inpp_noSo.html()
        const dt_deskripsi = inpp_deskripsi.html()
        const dt_buyer = inpp_buyer.html()
        const dt_warna = inpp_warna.html()
        const dt_trans = inpp_trans.html()

        const dt_style = brcStyle.val()
        // inpp_trans

        // Query parameters
        let params = {
            ukuran: inpp_slcUkuran.val(),
            ukuran_text: inpp_slcUkuran.find("option:selected").text(),
            qty: inpp_qty.val(),
            qtyp: inpp_qtyp.val(),
            noSample: dt_noSample,
            deskripsi: dt_deskripsi,
            buyer: '',
            warna: dt_warna,
            trans: dt_trans,
            style: dt_style
        };

        // Buat query string
        let queryString = $.param(params); // Convert objek ke query string
        let fullUrl = appUrl(`trans/work-order/generate?${queryString}`);
        //   let fullUrl = `trans/sales-order/generate?${queryString}`;

        // Buka link di tab baru
        window.open(fullUrl, '_blank');
        //   setTimeout(() => {
        //     // inpp_trans.html(data.id);
        //     mdlPrint.modal("hide");
        // }, 500);

    });

    function base64ToBlob(base64, contentType = '', sliceSize = 512) {
        const byteCharacters = atob(base64); // Hapus prefix "data:image/png;base64,"
        const byteArrays = [];

        for (let offset = 0; offset < byteCharacters.length; offset += sliceSize) {
            const slice = byteCharacters.slice(offset, offset + sliceSize);
            const byteNumbers = new Array(slice.length);

            for (let i = 0; i < slice.length; i++) {
                byteNumbers[i] = slice.charCodeAt(i);
            }

            const byteArray = new Uint8Array(byteNumbers);
            byteArrays.push(byteArray);
        }

        return new Blob(byteArrays, { type: contentType });
    }


});

function readURL(input, id) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function (e) {
            const imageUrl = e.target.result;
            const imgElement = document.getElementById('linkFileSalesOrder');
            imgElement.classList.remove("d-none");
            imgElement.src = imageUrl; // Set src dari <img> ke data URL
        };
        reader.readAsDataURL(input.files[0]);
    }
}

let btnExcel = $("#btn_excel");
btnExcel.on("click", function () {
    let from_date = $("#from_date").val();
    let to_date = $("#to_date").val();
    let inpFilterBuyer = $('#filter_buyer');


    if (from_date == null || from_date == "" || from_date == undefined) {
        Swal.fire({
            text: "From Date Export Harus Diisi!",
            icon: 'warning',
            showConfirmButton: false,
            timer: 2000
        });
        return false;
    }
    else if (to_date == null || to_date == "" || to_date == undefined) {
        Swal.fire({
            text: "To Date Export Harus Diisi!",
            icon: 'warning',
            showConfirmButton: false,
            timer: 2000
        });
        return false;
    }
    else if (parseDate(from_date) > parseDate(to_date)) {
        Swal.fire({
            text: "From Date tidak boleh lebih besar dari To Date!",
            icon: 'warning',
            showConfirmButton: false,
            timer: 2000
        });
        return false;
    }

    else {
        let url = appUrl("trans/sales-order/print_excel_lists/" + from_date + "/" + to_date + "/" + inpFilterBuyer.val());
        window.open(url, '_blank');
    }
});

function parseDate(str) {
    // format dd-mm-yyyy
    let parts = str.split("-");
    return new Date(parts[2], parts[1] - 1, parts[0]);
    // year, monthIndex (0=Jan), day
}