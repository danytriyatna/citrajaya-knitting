

$(document).ready(function () {
    let inpData = $('#data_id');
    let inpDeskripsi = $('#desc_style');
    let inpStyle = $('#style');
    let inpBuyer = $('#select_buyer');
    let inpTglTransaksi = $('#tgl_sample');
    let inpTglDeadline = $('#tgl_deadline');
    let inpKetSample = $('#ket_sample');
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

    let fileSample = $('#fileSample');
    let fileSampleOld = $('#fileSampleOld');
    let linkFileSample = $('#linkFileSample');
    let deskripsiText = $('#deskripsiText');
    let tglSampleText = $('#tglSampleText');
    let buyerText = $('#buyerText');
    let tglDeadlineText = $('#tglDeadlineText');
    let noSampleText = $('#noSampleText');
    let fotoText = $('#fotoText');
    let rowDet = $("#rowDet")
    let noSample = $("#no_sample");

    let isModal = $("#modal-form-add-po");
    let isModalPO = $("#modal-form-po");
    var idSample = null
    var idSampleDet = null
    var status = null

    const brcStyle = $("#style_input");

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
            // Ambil data-warna dari option yang dipilih
            const selectedOption = $(this).find('option:selected');
            const idWarna = selectedOption.data('warna');

            const $warna = $('#' + warnaId);

            if (idWarna) {
                // Set value select2 warna lalu trigger
                $warna.val(idWarna).trigger('change');
            }
        });
    });


    // conf function 
    let cellMoney = function (cell, formatterParams) {
        const isEditable = cell.getElement().className.indexOf('tabulator-editable') >= 0
        let classN = `text-right tabulator-cell text-end${isEditable ? ' tabulator-editable' : ''}`;
        cell.getElement().className = classN;

        let isVal = number_format(cell.getValue(), 2, ',', '.');
        return isVal; //return the contents of the cell;
    }

    function number_format(number, decimals, dec_point, thousands_sep) {
        // Strip all characters but numerical ones.
        number = (number + '').replace(/[^0-9+\-Ee.]/g, '');
        var n = !isFinite(+number) ? 0 : +number,
            prec = !isFinite(+decimals) ? 0 : Math.abs(decimals),
            sep = (typeof thousands_sep === 'undefined') ? ',' : thousands_sep,
            dec = (typeof dec_point === 'undefined') ? '.' : dec_point,
            s = '',
            toFixedFix = function (n, prec) {
                var k = Math.pow(10, prec);
                return '' + Math.round(n * k) / k;
            };
        // Fix for IE parseFloat(0.55).toFixed(0) = 0;
        s = (prec ? toFixedFix(n, prec) : '' + Math.round(n)).split('.');
        if (s[0].length > 3) {
            s[0] = s[0].replace(/\B(?=(?:\d{3})+(?!\d))/g, sep);
        }
        if ((s[1] || '').length < prec) {
            s[1] = s[1] || '';
            s[1] += new Array(prec - s[1].length + 1).join('0');
        }
        return s.join(dec);
    }

    // Fungsi untuk mengambil nilai bottomCalc
    function getBottomCalcValue(table, columnField) {
        // Ambil kolom berdasarkan field
        let column = table.getColumn(columnField);

        if (!column) {
            console.error("Kolom tidak ditemukan:", columnField);
            return null;
        }

        // Ambil nilai hasil bottomCalc
        var calcValue = table.getCalcResults().bottom.qty; // Hasil bottomCalc
        return calcValue;
    }

    let buttonQRAction = function (cell) {
        if (cell.getData().id) {
            let fmBtnQRCode = "";
            fmBtnQRCode = ` <button type="button" class="btn btn-sm btn-info" title='qr code'><i class="fa fa-print" title='qr code'></i></button>`;
            return fmBtnQRCode;
        }
    }

    let buttonRowAction = function (cell) {
        let fmBtnDelete = "";
        let fmBtnEdit = "";

        // if (status == 0){
        // }
        fmBtnDelete = `<button type="button" class="btn btn-sm btn-danger" title='delete'><i class="fa fa-trash" title='delete'></i></button>`;

        fmBtnEdit = ` <button type="button" class="btn btn-sm btn-warning text-dark" title='edit'><i class="fa fa-edit" title='edit'></i></button>`;

        return fmBtnEdit + " " + fmBtnDelete;
    };

    let dtList = new Tabulator("#dt-list", {
        columns: [
            { formatter: cardFormatter, hozAlign: "center", widthGrow: 1, headerSort: false },
        ],
        responsiveLayout: true, // Untuk membuat tabel responsif
        layout: "fitColumns",
        locale: 'id',
        ajaxURL: "/trans/sample/list",
        ajaxConfig: "POST",
        sortMode: "remote",
        filterMode: "remote",
        placeholder: "Tidak ada data",
        ajaxRequesting: function (url, params) {
            params.start = params.size * (params.page - 1);
            params.length = params.size;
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

    let dtListDetail = new Tabulator("#dt-detail", {
        pagination: true,
        paginationSize: 10,
        paginationButtonCount: 5,
        columns: [
            {
                headerSort: false,
                title: 'Aksi',
                formatter: buttonRowAction,
                width: '15%', align: "center", cssClass: "text-center",
                cellClick: function (e, cell) {
                    let row = cell.getRow();
                    let data_row = row.getData();
                    if (e.target.title === 'delete') {
                        Swal.fire({
                            title: "Apakah anda yakin ingin menghapus data?",
                            icon: 'question',
                            confirmButtonText: 'Hapus',
                            confirmButtonColor: '#dc3545',
                            showCancelButton: true,
                            cancelButtonText: 'Batal',
                            cancelButtonColor: '#6C757D'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                deleteData(data_row.id)
                            }
                        })
                    } else if (e.target.title === 'edit') {
                        getDetailQty(idSample, data_row.id)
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
        ],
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
            { headerSort: false, title: "No", formatter: "rownum", cssClass: 'text-center', hozAlign: "center", width: 50, resizable: false },
            { headerSort: false, title: "id_ukuran", field: "id_ukuran", cssClass: 'text-center', hozAlign: "center", visible: false },
            { headerSort: false, title: "Ukuran", field: "ukuran", cssClass: 'text-center', hozAlign: "center", widthGrow: 2, minWidth: 70 },
            {
                headerSort: false, title: "QTY", field: "qty", cssClass: 'text-center', hozAlign: "center", widthGrow: 2, minWidth: 70, editor: "number", cellEdited: updateTotal,
                bottomCalc: "sum", bottomCalcFormatter: cellMoney, formatter: cellMoney
            },
            {
                headerSort: false, title: "Price", field: "harga_satuan", formatter: "money", formatterParams: {
                    decimal: ",",
                    thousand: ".",
                    symbol: "Rp",  // Simbol mata uang Rupiah
                    precision: 0,   // Tidak ada desimal
                }, hozAlign: "right", widthGrow: 3, minWidth: 110, editor: "number", cellEdited: updateTotal,
                bottomCalc: "sum", bottomCalcFormatter: cellMoney, formatter: cellMoney
            },
            {
                headerSort: false, title: "Total", field: "harga_total", formatter: "money", formatterParams: {
                    decimal: ",",
                    thousand: ".",
                    symbol: "Rp",  // Simbol mata uang Rupiah
                    precision: 0,   // Tidak ada desimal
                }, hozAlign: "right", widthGrow: 3, minWidth: 110,
                bottomCalc: "sum", bottomCalcFormatter: cellMoney, formatter: cellMoney
            },
        ],

        locale: 'id',
        layout: 'fitColumns',
        resizableColumnFit: true,
        height: '300px',
        placeholder: "Tidak ada data",
        pagination: false
    });

    function updateTotal(cell) {
        let row = cell.getRow();
        if (row) {
            let newTotal = calculateTotal(row.getData());
            row.update({ harga_total: newTotal });
        }
        recalcGramasi();
    }

    function recalcGramasi() {
        if (!dtListDetailGram) return;
        let detailQty = getBottomCalcValue(dtListDetailQty, 'qty') || 0;
        let calcQty = (detailQty && parseFloat(detailQty) > 0) ? parseFloat(detailQty) : 1;
        let loss = parseFloat(inpDetailLoss.val());
        if (isNaN(loss) || loss <= 0) {
            loss = 5;
            inpDetailLoss.val(5);
        }

        let rows = dtListDetailGram.getRows();
        window.isUpdatingRowGram = true;
        try {
            rows.forEach(row => {
                let rowData = row.getData();
                let val_gram = parseFloat(rowData.gram) || 0;
                let val_gram_nd = val_gram * calcQty;
                let val_kg = val_gram_nd / 1000;
                let val_kg_loss = loss > 0 ? (val_kg * loss) / 100 : 0;
                let val_total = parseFloat(val_kg) + parseFloat(val_kg_loss);

                row.update({
                    qty: calcQty,
                    loss: loss,
                    gram_nd: val_gram_nd,
                    kg: val_kg,
                    kg_loss: val_kg_loss,
                    total: val_total
                });
            });
        } finally {
            window.isUpdatingRowGram = false;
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

    // declarre untuk variable print qr
    const mdlPrint = $("#modal-print-barcode");
    const inpp_foto = $("#fotoPrint");
    const inpp_noSample = $("#noSamplePrint");
    const inpp_deskripsi = $("#deskripsiPrint");
    const inpp_tglSample = $("#tglSamplePrint");
    const inpp_tglDeadline = $("#tglDeadlinePrint");
    const inpp_buyer = $("#buyerPrint");
    const inpp_warna = $("#warnaPrint");
    const inpp_trans = $("#warnaTrans");

    function cardFormatter(cell, formatterParams, onRendered) {
        let data = cell.getRow().getData(); // Ambil data row
        // console.log(data)
        let btnAksi = `<button type="button" class="btn btn-sm btn-warning text-dark edit" data-id="${data.id}"> <i class="fa fa-edit"></i> Edit</button>
                        <button type="button" class="btn btn-sm btn-danger delete" data-id="${data.id}"> <i class="fa fa-trash"></i> Hapus</button>
                         <button type="button" hidden  class="btn btn-sm btn-info print" data-id="${data.id}"> <i class="fa fa-print"></i> Cetak</button>`
        let status = ` <i class="fa fa-dot-circle text-muted m-e-6"></i>
                    <span class="f-w-700 text-muted">`+ data.status + `</span>`
        console.log(data.status)
        if (data.status === 'Submit' || data.status === 'Approval') {
            btnAksi = `<button type="button" class="btn btn-sm btn-warning text-dark edit" data-id="${data.id}"> <i class="fa fa-edit"></i> Edit</button>
            <button type="button" hidden class="btn btn-sm btn-danger delete" data-id="${data.id}"> <i class="fa fa-trash"></i> Hapus</button>
            <button type="button"  class="btn btn-sm btn-info print" data-id="${data.id}"> <i class="fa fa-print"></i> Cetak</button>
            `
            status = ` <i class="fa fa-check-circle text-success m-e-6"></i>
                    <span class="f-w-700 text-success">`+ data.status + `</span>`
        }

        var cardHtml = `<div class="card shadow-sm">
                  <div class="card-header">
                    <div class="row">
                      <div class="col-sm-6 text-start">
                        ${btnAksi}
                      </div>
                      <div class="col-sm-6">
                        <div class="d-flex justify-content-end" style="column-gap: 8px;">
                          
                          <div class="card m-y-0 cursor-pointer">
                            <div class="card-body p-y-4">
                              <div class="d-flex justify-content-start align-items-center f-s-11">
                                ${status}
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
                        <h6 class="f-w-700 m-b-6">${data.kode_sample}</h6>
                        <p class="f-w-500 m-y-0">${data.style}</p>
                        <p class="f-w-500 m-y-0">${data.deskripsi}</p>
                        <hr class="m-y-8" />
                        <p class="m-y-0"><i class="fa fa-calendar-day f-s-11"></i>&nbsp; ${formatterDate(data.tgl_transaksi)}</p>
                        <p class="m-y-0"><i class="fa fa-calendar-week f-s-11"></i>&nbsp; <em>Deadline: ${formatterDate(data.tgl_deadline)}</em></p>
                        <p class="m-t-8 badge bg-secondary d-inline-block"><i class="fa fa-user f-s-11"></i>&nbsp; ${data.nama}</p>
                        ${data.file_gambar ? `<a class="hover-zoom-rotate" href="${data.file_gambar}" target="_blank"><img class="m-t-0 d-block object-fit-cover rounded" src="${data.file_gambar}" alt="Foto Sample" width="160px" height="90px" onerror="this.onerror=null;if(this.src.indexOf('.jfif')!==-1){this.src=this.src.replace('.jfif','.jpeg');}else if(this.src.indexOf('.jpeg')!==-1){this.src=this.src.replace('.jpeg','.jfif');}else{this.src='assets/images/sample-dummy.png';}" /></a>` : `<img class="m-t-0 d-block object-fit-cover rounded opacity-50" src="assets/images/sample-dummy.png" alt="Foto Sample" width="160px" height="90px" />`}
                      </div>
                      <div class="col-sm-9">
                           <div id="dt-list-detail-${data.id}" class="table-responsive table-striped"></div>
                      </div>
                    </div>
                  </div>
                </div>`;


        // declarre untuk variable print qr
        const canPrintQRSample = (window.CAN_PRINT_QR_SAMPLE === true);
        const print_btn = () => {
            if (!canPrintQRSample) return '';
            let btn = `<button type="button" class="btn btn-sm btn-info" data-bs-toggle="modalz" title="print-warna"> <i class="fa fa-print" title="print-warna"></i></button>`;
            return btn
        }


        onRendered(() => {
            let isColumn = [
                { headerSort: false, title: "No", field: "no", width: "5%" },
                {
                    headerSort: false, title: "QR", width: "10%", hozAlign: "center", visible: canPrintQRSample, formatter: print_btn,
                    cellClick: function (e, cell) {
                        if (!canPrintQRSample) return;
                        let row = cell.getRow();
                        let rowIndex = cell.getRow().getPosition();
                        let data_row = row.getData();
                        if (e.target.title === 'print-warna') {
                            qty_ukuran = [];
                            const xdata = data.ref_data;
                            const inpp_slcUkuran = $("#print_slc_ukuran");
                            const inpp_qty = $("#print_qty");
                            const inpp_qtyp = $("#print_qtyp");
                            const allowed = data.key_ukuran.map(x => x.key_ukuran); // ambil semua kode_ukuran
                            const select = document.getElementById('print_slc_ukuran');

                            select.querySelectorAll('option').forEach(opt => {
                                if (opt.value === '' || allowed.includes(opt.value)) {
                                    opt.hidden = false; // tampilkan kalau cocok
                                    if (opt.value == 'all') {
                                        qty_ukuran[opt.value] = data_row["all_"]
                                    }
                                    else {
                                        qty_ukuran[opt.value] = data_row[opt.value]
                                    }
                                } else {
                                    opt.hidden = true; // sembunyikan kalau tidak ada di daftar
                                }
                            });
                            let keys = Object.keys(data_row);
                            // inpp_slcUkuran
                            inpp_qty.val(1)
                            inpp_qtyp.val(1)

                            inpp_foto.attr('src', data.file_gambar);
                            inpp_noSample.html(data.kode_sample)
                            inpp_deskripsi.html(data.deskripsi);
                            inpp_warna.html(data_row.colordasar);
                            inpp_tglSample.html(formatterDate(data.tgl_transaksi))
                            inpp_tglDeadline.html(data.tgl_deadline ? formatterDate(data.tgl_deadline) : '-')

                            inpp_buyer.html(data.nama)

                            setTimeout(() => {
                                inpp_trans.html(data_row.id);
                                mdlPrint.modal("show");
                            }, 500);
                        }
                    }
                },
                { headerSort: false, cssClass: 'text-start', title: "Colour", field: "colorsampledasar" }
            ]

            for (const el of data.key_ukuran) {
                const isKey = (el.key_ukuran == 'all') ? 'all_' : el.key_ukuran
                isColumn.push({
                    headerSort: false,
                    title: el.kode_ukuran,
                    field: isKey,
                    cssClass: "text-center",
                    hozAlign: "center",
                    width: "7%",
                    bottomCalc: "sum", // Menambahkan kalkulasi sum di bagian bawah kolom
                    bottomCalcFormatter: "money", // Format hasil kalkulasi sebagai uang
                    bottomCalcFormatterParams: {
                        decimal: ",",
                        thousand: ".",
                        symbol: "", // Simbol mata uang Rupiah
                        precision: 0 // Tidak ada desimal
                    }
                });
            }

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
                });

            let pos = cell.getRow().getPosition() || 0;
            setTimeout(() => {
                let elTarget = document.getElementById(`dt-list-detail-${data.id}`);
                if (elTarget) {
                    new Tabulator(elTarget, {
                        data: data.detail,
                        layout: "fitColumns",
                        resizableColumnFit: true,
                        columns: isColumn,
                    });
                }
            }, pos * 20);
        });

        return cardHtml; // Return HTML Card
    }

    $(document).on("click", "#dt-list .edit", function (e) {
        e.preventDefault();
        let id = $(this).data("id");
        if (!id) return;
        fileSample.val(null);
        linkFileSample.attr('src', "");
        linkFileSample.addClass("d-none");
        getDetail(id);
    });

    $(document).on("click", "#dt-list .print", function (e) {
        e.preventDefault();
        let id = $(this).data("id");
        if (!id) return;
        window.open(`${baseUrl}/trans/sample/print/${id}`, "_blank");
    });

    $(document).on("click", "#dt-list .delete", function (e) {
        e.preventDefault();
        let id = $(this).data("id");
        if (!id) return;
        Swal.fire({
            title: "Apakah anda yakin ingin menghapus data?",
            icon: 'question',
            confirmButtonText: 'Hapus',
            confirmButtonColor: '#dc3545',
            showCancelButton: true,
            cancelButtonText: 'Batal',
            cancelButtonColor: '#6C757D'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.replace(baseUrl + "/trans/sample/delete/list" + id);
            }
        });
    });

    $("#btn-add").on("click", function () {
        let today = new Date().toISOString().split('T')[0];
        inpData.val("")
        linkFileSample.addClass("d-none")
        linkFileSample.attr('src', "")
        fileSampleOld.val("")
        fileSample.val("")
        inpDeskripsi.val("")
        inpBuyer.val("").trigger("change")
        inpTglTransaksi.val(formatterDate(today))
        inpTglDeadline.val("")
        inpKetSample.val("")
        noSample.val("");
        inpStyle.val("");
        rowDet.hide()
        $("#btn-save").hide()
        $("#btn-draft").show()
        isModal.modal("show");
    });

    $("#btn-add-detail").on("click", function () {
        idSample = inpData.val()
        idSampleDet = null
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
        if (dtListDetail.getData().length > 0) {
            Swal.fire({
                title: "Apakah anda ingin mensubmit data Sample ?",
                icon: 'question',
                confirmButtonText: 'Simpan',
                confirmButtonColor: '#198754',
                showCancelButton: true,
                cancelButtonText: 'Batal',
                cancelButtonColor: '#6C757D'
            }).then((result) => {
                if (result.isConfirmed) {
                    simpanData(1)
                }
            })
        } else {
            Swal.fire({
                text: "Detail data harus diisi",
                icon: 'error',
                showConfirmButton: false,
                timer: 2000
            });
        }
    });
    $("#btn-draft").on("click", function (e) {
        e.preventDefault()
        simpanData(0)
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

        var months = {
            "Januari": "01",
            "Februari": "02",
            "Maret": "03",
            "April": "04",
            "Mei": "05",
            "Juni": "06",
            "Juli": "07",
            "Agustus": "08",
            "September": "09",
            "Oktober": "10",
            "November": "11",
            "Desember": "12"
        };

        var parts = localeDate.split(" ");
        var day = parts[0].padStart(2, '0');
        var month = months[parts[1]];
        var year = parts[2];

        return `${year}-${month}-${day}`;
    }

    function getDetail(id) {
        $.ajax({
            url: `/trans/sample/detail/${id}`,
            type: 'GET',
            dataType: 'json',
            success: function (data) {
                idSample = id
                status = data.status
                rowDet.show()
                if (data.status == 1) {
                    $("#btn-save").hide()
                    // $("#btn-draft").hide()
                    // $("#btn-add-detail").hide()
                } else {
                    $("#btn-save").show()
                    $("#btn-draft").show()
                    $("#btn-add-detail").show()
                }
                inpData.val(data.id)
                inpDeskripsi.val(data.deskripsi)
                fileSampleOld.val(data.gambar_id)
                inpKetSample.val(data.keterangan)
                inpBuyer.val(data.id_konsumen).trigger('change')
                noSample.val(data.kode_sample);
                inpStyle.val(data.style);
                inpTglDeadline.val(formatterDate(data.tgl_deadline))
                inpTglTransaksi.val(formatterDate(data.tgl_transaksi))
                if (data.file_gambar) {
                    fileSampleOld.val(data.gambar_id)
                    linkFileSample.removeClass("d-none")
                    linkFileSample.attr('src', data.file_gambar)
                }

                // dtListDetail.setData(data.detail)
                setColumDetailData(data)
                isModal.modal("show");

            },
            error: function (xhr, status, error) {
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
                        if (confirm("Anda yakin akan menghapus data?")) {
                            deleteData(data_row.id)
                            // window.location.replace(baseUrl + "/trans/sales-order/delete/detail" + data_row.id);
                        }
                    } else if (e.target.title === 'edit') {
                        getDetailQty(idSample, data_row.id)
                    }
                }
            },
            { headerSort: false, title: "Colour", field: "colour" },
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

    let isSelect2BarangInit = false;
    function ensureSelect2Barang() {
        if (!isSelect2BarangInit) {
            isSelect2BarangInit = true;
            $('.select2-barang-lazy').select2({
                dropdownParent: $('#modal-form-po'),
                width: '100%'
            });
        }
    }

    isModalPO.on('show.bs.modal shown.bs.modal', function () {
        ensureSelect2Barang();
        setTimeout(function () {
            if (typeof dtListDetailQty !== 'undefined') dtListDetailQty.redraw(true);
            if (typeof dtListDetailGram !== 'undefined') dtListDetailGram.redraw(true);
        }, 50);
        setTimeout(function () {
            if (typeof dtListDetailQty !== 'undefined') dtListDetailQty.redraw(true);
            if (typeof dtListDetailGram !== 'undefined') dtListDetailGram.redraw(true);
        }, 250);
    });

    function getDetailQty(id, idDet) {
        ensureSelect2Barang();
        dtListDetailQty.setData([])
        $.ajax({
            url: `/trans/sample/detail-qty/${id}/${idDet}`,
            type: 'GET',
            dataType: 'json',
            success: function (data) {
                isModal.modal("hide")
                if (status == 1) {
                    // $("#btn-save-detail").hide()
                } else {
                    $("#btn-save-detail").show()
                }
                // console.log(data);
                noSampleText.html(data.kode_sample)
                deskripsiText.html(data.deskripsi)
                tglSampleText.html(`<i class="fa fa-calendar-day f-s-11"></i>&nbsp; ${formatterDate(data.tgl_transaksi)}`)
                buyerText.html(`<i class="fa fa-user f-s-11"></i>&nbsp; ${data.nama}`)
                fotoText.attr("src", data.file_gambar)
                tglDeadlineText.html(`<i class="fa fa-calendar-week f-s-11"></i>&nbsp; <em>Deadline: ${formatterDate(data.tgl_deadline)}</em>`)
                if (data.detail) {
                    idSampleDet = data.detail.id;
                    let isViaBarang = !!(data.detail.id_barang_1 || data.detail.id_barang_2 || data.detail.id_barang_3 || data.detail.id_barang_4 || data.detail.id_barang_5 || data.detail.id_barang_6 || data.detail.id_barang_7 || data.detail.id_barang_8);

                    inpPoBarang1.val(data.detail.id_barang_1).trigger('change');
                    inpPoBarang2.val(data.detail.id_barang_2).trigger('change');
                    inpPoBarang3.val(data.detail.id_barang_3).trigger('change');
                    inpPoBarang4.val(data.detail.id_barang_4).trigger('change');
                    inpPoBarang5.val(data.detail.id_barang_5).trigger('change');
                    inpPoBarang6.val(data.detail.id_barang_6).trigger('change');
                    inpPoBarang7.val(data.detail.id_barang_7).trigger('change');
                    inpPoBarang8.val(data.detail.id_barang_8).trigger('change');

                    inpPoWarna1.val(isViaBarang ? (data.detail.id_barang_1 ? data.detail.id_warna_1 : '') : data.detail.id_warna_1).trigger('change');
                    inpPoWarna2.val(isViaBarang ? (data.detail.id_barang_2 ? data.detail.id_warna_2 : '') : data.detail.id_warna_2).trigger('change');
                    inpPoWarna3.val(isViaBarang ? (data.detail.id_barang_3 ? data.detail.id_warna_3 : '') : data.detail.id_warna_3).trigger('change');
                    inpPoWarna4.val(isViaBarang ? (data.detail.id_barang_4 ? data.detail.id_warna_4 : '') : data.detail.id_warna_4).trigger('change');
                    inpPoWarna5.val(isViaBarang ? (data.detail.id_barang_5 ? data.detail.id_warna_5 : '') : data.detail.id_warna_5).trigger('change');
                    inpPoWarna6.val(isViaBarang ? (data.detail.id_barang_6 ? data.detail.id_warna_6 : '') : data.detail.id_warna_6).trigger('change');
                    inpPoWarna7.val(isViaBarang ? (data.detail.id_barang_7 ? data.detail.id_warna_7 : '') : data.detail.id_warna_7).trigger('change');
                    inpPoWarna8.val(isViaBarang ? (data.detail.id_barang_8 ? data.detail.id_warna_8 : '') : data.detail.id_warna_8).trigger('change');
                }

                dtListDetailQty.setData(data.detailUkuran);

                window.savedGramMapByBarang = {};
                window.savedGramMapByIndex = {};
                if (data.detail_gram && data.detail_gram.length > 0) {
                    data.detail_gram.forEach((gRow, idx) => {
                        let valGram = parseFloat(gRow.gram) || 0;
                        if (gRow.id_barang) window.savedGramMapByBarang[gRow.id_barang] = valGram;
                        window.savedGramMapByIndex[idx] = valGram;
                    });
                }

                dtListDetailGram.setData(data.detail_gram);
                isModalPO.modal("show");
                setTimeout(() => {
                    dtListDetailQty.redraw(true)
                    dtListDetailGram.redraw(true);

                    let tableColumn = dtListDetailGram.getData()
                    // let total_gram = 0;
                    // if (tableColumn.length > 0) {
                    //     let index_total = tableColumn.length - 1;
                    //     total_gram = tableColumn[index_total].persen
                    // }
                    let total_gram = tableColumn.reduce(function (sum, row) {
                        return sum + (parseFloat(row.gram) || 0);
                    }, 0);
                    updateRow([], total_gram)
                }, 500);
            },
            error: function (xhr, status, error) {
                console.error('Error fetching data:', error);
            }
        });
    }

    function generateQRCode(data) {
        $.ajax({
            type: 'POST',
            url: '/trans/sample/generate',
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

    // $("#btn-cetak-print").on('click', function (e) {
    //     e.preventDefault()

    //     //   const inpp_slcWarna = $("#print_slc_warna");
    //     const inpp_slcUkuran = $("#print_slc_ukuran");
    //     const inpp_qty       = $("#print_qty");
    //     const inpp_qtyp      = $("#print_qtyp");

    //     // mdlPrint
    //     const dt_noSample = inpp_noSample.html()
    //     const dt_deskripsi = inpp_deskripsi.html()
    //     const dt_buyer = inpp_buyer.html()
    //     const dt_warna = inpp_warna.html()
    //     // inpp_trans

    //     // Query parameters
    //     let params = {
    //         ukuran : inpp_slcUkuran.val(),
    //         qty : inpp_qty.val(),
    //         qtyp : inpp_qtyp.val(),
    //         noSample : dt_noSample,
    //         deskripsi : dt_deskripsi,
    //         buyer : '',
    //         warna : dt_warna,
    //       };

    //       // Buat query string
    //       let queryString = $.param(params); // Convert objek ke query string
    //       let fullUrl = `trans/sample/generate?${queryString}`;

    //       // Buka link di tab baru
    //       window.open(fullUrl, '_blank');
    //     //   setTimeout(() => {
    //     //     // inpp_trans.html(data.id);
    //     //     mdlPrint.modal("hide");
    //     // }, 500);

    // });
    $("#btn-cetak-print").on('click', function (e) {
        e.preventDefault();

        if (window.CAN_PRINT_QR_SAMPLE !== true) {
            Swal.fire({ text: "Anda tidak memiliki akses untuk Print QR Sample!", icon: 'error' });
            return;
        }

        //   const inpp_slcWarna = $("#print_slc_warna");
        const inpp_slcUkuran = $("#print_slc_ukuran");
        const inpp_qty = $("#print_qty");
        const inpp_qtyp = $("#print_qtyp");
        const inpp_printType = $("#print_type");

        if (!inpp_slcUkuran.val()) {
            Swal.fire({ text: "Ukuran harus dipilih terlebih dahulu!", icon: 'warning' });
            return;
        }
        const qtyVal = parseFloat((inpp_qty.val() || '0').toString().replace(',', '.')) || 0;
        const qtypVal = parseFloat((inpp_qtyp.val() || '0').toString().replace(',', '.')) || 0;
        if (qtyVal <= 0 || qtypVal <= 0) {
            Swal.fire({ text: "Qty dan Qty Print harus lebih dari 0!", icon: 'warning' });
            return;
        }

        // mdlPrint
        const dt_noSample = inpp_noSample.html()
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
            print_type: inpp_printType.val(),
            noSample: dt_noSample,
            deskripsi: dt_deskripsi,
            buyer: '',
            warna: dt_warna,
            trans: dt_trans,
            style: dt_style
        };

        // Buat query string
        let queryString = $.param(params); // Convert objek ke query string
        let fullUrl = `trans/work-order/generate?${queryString}`;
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

    function deleteData($id) {

        $.ajax({
            type: 'POST',
            url: '/trans/sample/delete/detail',
            data: { id: $id },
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
                    getDetail(idSample)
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

    function simpanData(status) {

        let validation = true
        if (inpDeskripsi.val().length == 0) validation = false
        if (inpBuyer.val().length == 0) validation = false
        if (inpTglDeadline.val().length == 0) validation = false
        if (inpTglTransaksi.val().length == 0) validation = false
        if (fileSample[0].files[0] == undefined && fileSampleOld.val().length == 0) validation = false

        if (validation) {
            var formData = new FormData();
            formData.append("id", inpData.val());
            formData.append("status", status);
            formData.append("style", inpStyle.val());
            formData.append("deskripsi", inpDeskripsi.val());
            formData.append("fileSample", fileSample[0].files[0] == undefined ? null : fileSample[0].files[0]);
            formData.append("fileIdSampleOld", fileSampleOld.val());
            formData.append("idKonsumen", inpBuyer.val());
            formData.append("tglDeadline", formatLocaleDate(inpTglDeadline.val()));
            formData.append("tglTransaksi", formatLocaleDate(inpTglTransaksi.val()));
            formData.append("keterangan", inpKetSample.val());
            let data = dtListDetail.getData()
            if (data) {
                const totalHarga = data.reduce((sum, item) => sum + parseFloat(item.harga_satuan), 0);
                const totalQty = data.reduce((sum, item) => sum + parseInt(item.s) + parseInt(item.m) + parseInt(item.l) + parseInt(item.xl) + parseInt(item.xxl) + parseInt(item.xxxl) + parseInt(item.all), 0);
                formData.append("qty", totalQty)
                formData.append("hargaTotal", totalHarga)
            }
            $.ajax({
                type: 'POST',
                url: '/trans/sample/save',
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

        let dataUkuran = dtListDetailQty.getData().filter(x => x.qty && x.harga_satuan);

        let dtGram = dtListDetailGram.getData()
        if (dataUkuran.length == 0) {
            return Swal.fire({
                text: "Ukuran Minimal satu harus diisi",
                icon: 'warning',
                showConfirmButton: false,
                timer: 2000
            });
        }

        let isUsingBarang = !!(inpPoBarang1.val() || inpPoBarang2.val() || inpPoBarang3.val() || inpPoBarang4.val() || inpPoBarang5.val() || inpPoBarang6.val() || inpPoBarang7.val() || inpPoBarang8.val());
        let w1 = isUsingBarang ? (inpPoBarang1.val() ? inpPoWarna1.val() : '') : inpPoWarna1.val();
        let w2 = isUsingBarang ? (inpPoBarang2.val() ? inpPoWarna2.val() : '') : inpPoWarna2.val();
        let w3 = isUsingBarang ? (inpPoBarang3.val() ? inpPoWarna3.val() : '') : inpPoWarna3.val();
        let w4 = isUsingBarang ? (inpPoBarang4.val() ? inpPoWarna4.val() : '') : inpPoWarna4.val();
        let w5 = isUsingBarang ? (inpPoBarang5.val() ? inpPoWarna5.val() : '') : inpPoWarna5.val();
        let w6 = isUsingBarang ? (inpPoBarang6.val() ? inpPoWarna6.val() : '') : inpPoWarna6.val();
        let w7 = isUsingBarang ? (inpPoBarang7.val() ? inpPoWarna7.val() : '') : inpPoWarna7.val();
        let w8 = isUsingBarang ? (inpPoBarang8.val() ? inpPoWarna8.val() : '') : inpPoWarna8.val();

        $.ajax({
            type: 'POST',
            url: '/trans/sample/save-detail',
            data: {
                warna1: w1,
                warna2: w2,
                warna3: w3,
                warna4: w4,
                warna5: w5,
                warna6: w6,
                warna7: w7,
                warna8: w8,
                barang1: inpPoBarang1.val(),
                barang2: inpPoBarang2.val(),
                barang3: inpPoBarang3.val(),
                barang4: inpPoBarang4.val(),
                barang5: inpPoBarang5.val(),
                barang6: inpPoBarang6.val(),
                barang7: inpPoBarang7.val(),
                barang8: inpPoBarang8.val(),
                dataGram: dtGram,
                dataUkuran: dataUkuran,
                idSample: idSample,
                idSampleDet: idSampleDet,
            },
            dataType: "json",
            beforeSend: function () {
                Swal.fire({
                    title: 'Loading...',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => {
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
                    getDetail(idSample);
                    if (dtList && typeof dtList.replaceData === 'function') {
                        dtList.replaceData();
                    }
                    isModalPO.modal("hide");
                } else {
                    Swal.fire({
                        html: response.message,
                        icon: 'error',
                        showConfirmButton: false,
                        timer: 2000
                    });
                }
            },
            error: function (e) {
                let msg = (e.responseJSON && e.responseJSON.message) ? e.responseJSON.message : "Terjadi kesalahan pada server.";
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

    $('#style').autocomplete({
        appendTo: '#modal-form-add-po',
        source: function (request, response) {
            // console.log(inpBuyer.val())
            if (inpBuyer.val() != '') {
                $.ajax({
                    url: "/trans/sample/get-style-konsumen",
                    dataType: "json",
                    data: {
                        kata_kunci: request.term,
                        konsumen: inpBuyer.val(),
                    },
                    type: 'post',
                    success: function (res) {
                        // console.log(res)
                        if (res.status) {
                            response(res.slc);
                        } else {
                            console.log(res.msg);
                        }
                    }
                });
            } else {
                inpDeskripsi.val('')
                Swal.fire({
                    text: 'Pilih Konsumen/Buyer terlebih dahulu !',
                    icon: 'warning',
                    showConfirmButton: false,
                    timer: 2000
                });
            }
        },
        minLength: 0,
        select: function (event, ui) {
            // console.log(ui)
            // addItem(ui.item.data);
        },
        open: function () {
            $(this).removeClass("ui-corner-all").addClass("ui-corner-top");
        },
        close: function () {
            $(this).removeClass("ui-corner-top").addClass("ui-corner-all");
            //   $( this ).val("");
        }
    });

    function getGramForSlot(idx) {
        let currentRows = dtListDetailGram ? dtListDetailGram.getData() : [];
        if (currentRows && currentRows[idx] && parseFloat(currentRows[idx].gram) > 0) {
            return parseFloat(currentRows[idx].gram);
        }
        if (window.savedGramMapByIndex && window.savedGramMapByIndex[idx] !== undefined && window.savedGramMapByIndex[idx] > 0) {
            return parseFloat(window.savedGramMapByIndex[idx]);
        }
        return 0;
    }

    $(document).on("change", "#po_barang1, #po_barang2, #po_barang3, #po_barang4, #po_barang5, #po_barang6, #po_barang7, #po_barang8", function () {
        let selectEl = $(this);
        let selectedOption = selectEl.find("option:selected");
        let idBarang = selectEl.val();
        let idWarna = selectedOption.attr("data-warna") || selectEl.find("option:selected").data("warna");
        let targetWarnaId = mapping[selectEl.attr("id")];

        if (idBarang && (!idWarna || idWarna == "0" || idWarna == "" || idWarna == "null")) {
            let namaBarang = selectedOption.text();
            Swal.fire({
                icon: 'warning',
                title: 'Validasi Relasi Warna',
                html: `Barang <b>${namaBarang}</b> belum memiliki relasi Warna di Master Barang!<br>Silakan tentukan warna barang terlebih dahulu.`,
                confirmButtonColor: '#3085d6',
                confirmButtonText: 'OK'
            });
            selectEl.val("").trigger("change.select2");
            if (targetWarnaId) {
                $("#" + targetWarnaId).val("").trigger("change");
            }
            buildGramasiData();
            return false;
        }

        if (targetWarnaId) {
            $("#" + targetWarnaId).val(idBarang ? (idWarna || "") : "").trigger("change");
        }

        buildGramasiData();
    });

    $(document).on("click", "#btn-refresh-gram", function (e) {
        e.preventDefault();
        setGramasi();
    });

    let inpDetailLoss = $("#loss_perc");
    function setGramasi() {
        detailQty = getBottomCalcValue(dtListDetailQty, 'qty');
        loss = inpDetailLoss.val().length > 0 ? parseFloat(inpDetailLoss.val()) : 0;

        Swal.fire({
            title: "Muat Ulang data Gramasi akan menyesuaikan ulang komposisi warna?",
            icon: 'question',
            confirmButtonText: 'Ya',
            confirmButtonColor: '#198754',
            showCancelButton: true,
            cancelButtonText: 'Batal',
            cancelButtonColor: '#6C757D'
        }).then((result) => {
            if (!result.isConfirmed) {
                return false;
            }
            buildGramasiData();
        });
    }

    function buildGramasiData() {
        detailQty = getBottomCalcValue(dtListDetailQty, 'qty') || 0;
        let calcQty = (detailQty && parseFloat(detailQty) > 0) ? parseFloat(detailQty) : 1;
        loss = parseFloat(inpDetailLoss.val());
        if (isNaN(loss) || loss <= 0) {
            loss = 5;
            inpDetailLoss.val(5);
        }

        let gramData = [];
        let slots = [
            { warna: inpPoWarna1, barang: inpPoBarang1, elWarna: $("#po_warna1") },
            { warna: inpPoWarna2, barang: inpPoBarang2, elWarna: $("#po_warna2") },
            { warna: inpPoWarna3, barang: inpPoBarang3, elWarna: $("#po_warna3") },
            { warna: inpPoWarna4, barang: inpPoBarang4, elWarna: $("#po_warna4") },
            { warna: inpPoWarna5, barang: inpPoBarang5, elWarna: $("#po_warna5") },
            { warna: inpPoWarna6, barang: inpPoBarang6, elWarna: $("#po_warna6") },
            { warna: inpPoWarna7, barang: inpPoBarang7, elWarna: $("#po_warna7") },
            { warna: inpPoWarna8, barang: inpPoBarang8, elWarna: $("#po_warna8") },
        ];

        slots.forEach((slot, idx) => {
            let valWarna = slot.warna.val();
            let valBarang = slot.barang.val();
            if (!valWarna && valBarang) {
                let fallbackWarna = slot.barang.find("option:selected").data("warna") || slot.barang.find("option:selected").attr("data-warna");
                if (fallbackWarna) {
                    valWarna = fallbackWarna;
                    slot.warna.val(fallbackWarna);
                }
            }
            let textWarna = slot.elWarna.find("option:selected").text();

            if ((valWarna && valWarna.toString().trim().length > 0) || (valBarang && valBarang.toString().trim().length > 0)) {
                let gramVal = getGramForSlot(idx);
                let val_gram_nd = gramVal * calcQty;
                let val_kg = val_gram_nd / 1000;
                let val_kg_loss = loss > 0 ? (val_kg * loss) / 100 : 0;
                let val_total = parseFloat(val_kg) + parseFloat(val_kg_loss);

                gramData.push({
                    'id': '',
                    'id_warna': valWarna ? valWarna : null,
                    'id_barang': valBarang ? valBarang : null,
                    'kode_warna': textWarna || '',
                    'qty': calcQty,
                    'loss': loss,
                    'persen': 0,
                    'gram': gramVal,
                    'gram_nd': val_gram_nd,
                    'kg': val_kg,
                    'kg_loss': val_kg_loss,
                    'total': val_total,
                });
            }
        });

        dtListDetailGram.setData(gramData);

        setTimeout(() => {
            let total_gram = gramData.reduce(function (sum, row) {
                return sum + (parseFloat(row.gram) || 0);
            }, 0);
            updateRow([], total_gram);
        }, 300);
    }


    let dtListDetailGram = new Tabulator("#dt-detail-gram", {
        columns: [
            {
                title: "Colour", field: "kode_warna", sorter: "string", headerSort: false, align: "center", cssClass: "text-left",
                widthGrow: 3, minWidth: 120
            },
            {
                title: "ID", field: "id", sorter: "string", headerSort: false, align: "center", cssClass: "text-end",
                visible: false
            },
            {
                title: "%", field: "persen", sorter: "string", headerSort: false, align: "center", cssClass: "text-end",
                widthGrow: 1, minWidth: 50
            },
            {
                title: "GRAM", field: "gram", sorter: "string", headerSort: false, align: "center", cssClass: "text-end tabulator-editable",
                widthGrow: 2, minWidth: 70, editor: "number", bottomCalc: "sum", bottomCalcFormatter: cellMoney, formatter: cellMoney,
                cellEdited: function (cell) {
                    if (window.isUpdatingRowGram) return;
                    window.isUpdatingRowGram = true;
                    try {
                        let dQty = getBottomCalcValue(dtListDetailQty, 'qty') || 0;
                        let qty = (dQty && parseFloat(dQty) > 0) ? parseFloat(dQty) : 1;
                        let rowData = cell.getRow().getData();
                        let tableColumn = cell._cell.column.cells;
                        let total_gram = 0;
                        if (tableColumn.length > 0) {
                            let index_total = tableColumn.length - 1;
                            total_gram = tableColumn[index_total].value;
                        }
                        updateRow(rowData, total_gram);
                        let val_gram = rowData.gram ? parseFloat(rowData.gram) : 0;
                        let val_gram_nd = val_gram * qty;
                        let val_kg = val_gram_nd / 1000;
                        let val_loss = parseFloat(inpDetailLoss.val());
                        if (isNaN(val_loss) || val_loss <= 0) {
                            val_loss = 5;
                            inpDetailLoss.val(5);
                        }
                        let val_kg_loss = val_loss > 0 ? (val_kg * val_loss) / 100 : 0;
                        let val_total = parseFloat(val_kg) + parseFloat(val_kg_loss);
                        let val_kuota = 0;
                        let val_kuota_tambah = val_kuota - val_total;

                        cell.getRow().update({
                            gram_nd: val_gram_nd,
                            kg: val_kg,
                            kg_loss: val_kg_loss,
                            total: val_total,
                            kuota: val_kuota,
                            kuota_tambah: val_kuota_tambah,
                        });
                    } finally {
                        window.isUpdatingRowGram = false;
                    }
                },
            },
            {
                title: "NEEDS<br>(GRAM)", field: "gram_nd", sorter: "string", headerSort: false, align: "center", cssClass: "text-end",
                widthGrow: 2, minWidth: 90, bottomCalc: "sum", bottomCalcFormatter: cellMoney, formatter: cellMoney,
            },

            {
                title: "IN KG", field: "kg", sorter: "string", headerSort: false, align: "center", cssClass: "text-end",
                widthGrow: 2, minWidth: 70, bottomCalc: "sum", bottomCalcFormatter: cellMoney, formatter: cellMoney,
            },

            {
                title: "LOSS<br>(KG)", field: "kg_loss", sorter: "string", headerSort: false, align: "center", cssClass: "text-end",
                widthGrow: 2, minWidth: 70, bottomCalc: "sum", bottomCalcFormatter: cellMoney, formatter: cellMoney,
            },

            {
                title: "NFP (KG)", field: "total", sorter: "string", headerSort: false, align: "center", cssClass: "text-end",
                widthGrow: 2, minWidth: 80, bottomCalc: "sum", bottomCalcFormatter: cellMoney, formatter: cellMoney,
            }
        ],
        locale: 'id',
        layout: 'fitColumns',
        resizableColumnFit: true,
        height: '300px',
        placeholder: "Tidak ada data",
        pagination: false,
        paginationSize: 99,
        paginationButtonCount: 2,
        paginationDataSent: {
            sorters: "order",
        },
        selectableRows: false
    });

    inpDetailLoss.on("change", function () {
        recalcGramasi();
    });

    function updateRow(data, total) {
        let rows = dtListDetailGram.getRows();
        rows.forEach(row => {
            let rowData = row.getData();
            let val_persen = total > 0 ? (rowData.gram / total) * 100 : 0;
            val_persen = val_persen > 0 ? val_persen.toFixed(2) : 0;
            row.update({ persen: val_persen });
        });
    }

});

function readURL(input, id) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function (e) {
            const imageUrl = e.target.result;
            const imgElement = document.getElementById('linkFileSample');
            imgElement.classList.remove("d-none");
            imgElement.src = imageUrl; // Set src dari <img> ke data URL
        };
        reader.readAsDataURL(input.files[0]);
    }
}