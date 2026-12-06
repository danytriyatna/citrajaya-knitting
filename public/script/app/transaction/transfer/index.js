$(document).ready(function () {
    let dtList = new Tabulator("#dt-list", {
        columns: [
            {
                title: " ", field: "aksi", headerSort: false, formatter: "html",
                width: "8%"
            },
            {
                title: 'TRANSACTION NO.', field: 'kode_transaksi', headerSort:false, sorter: 'string',
                width: "14%", formatter : "html"
            }, 
            {
                title: 'DATE', field: 'tanggal', headerSort:false, sorter: 'string',
                width: "13%"
            }, 
            {
                title: 'TRANSFER FORM', field: 'gudang_asal', formatter : "html", align: "center", cssClass: "text-center", headerSort:false,
                width: "17%", 
            },
            {
                title: 'TRANSFER TO', field: 'gudang_tujuan', formatter : "html", align: "center", cssClass: "text-center", headerSort:false,
                width: "17%", 
            },
            {
                title: 'CMT', field: 'nama_operator', formatter : "html", align: "center", cssClass: "text-center", headerSort:false,
                width: "17%", 
            },
            {
                title: 'STATUS', field: 'status', formatter : "html", align: "center", headerSort:false,
                width: "14%",hozAlign:"center",
            },
        ],
        layout: 'fitColumns', // set agar 100% lebar tabel
        ajaxURL: "/trans/item-transfer/list",
        placeholder: "Tidak ada data",
        ajaxConfig: "POST",
        ajaxSorting: true,
        ajaxFiltering: false,
        sortMode: "remote",
        filterMode: "remote",
        minHeight: 300,
        ajaxParams: function () {
            return {
                id_perusahaan: $("#filter_perusahaan").val() === "all" ? "" : $("#filter_perusahaan").val()
            };
        },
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

    const allExportOptions = $("#export_type option").map(function () {
        return { value: $(this).val(), text: $(this).text() };
    }).get();

    function syncExportTypeByPerusahaan() {
        let corp = $("#filter_perusahaan").val();
        let elExport = $("#export_type");
        let prevVal = elExport.val();

        elExport.empty();
        if (corp === "2") {
            elExport.append($("<option>", { value: "2", text: "Type: Transaksi" }));
            elExport.append($("<option>", { value: "4", text: "Type: Penerimaan (Gudang Tujuan)" }));
            if (prevVal === "2" || prevVal === "4") {
                elExport.val(prevVal);
            } else {
                elExport.val("2");
            }
        } else {
            allExportOptions.forEach(function (opt) {
                elExport.append($("<option>", { value: opt.value, text: opt.text }));
            });
            if (prevVal && elExport.find('option[value="' + prevVal + '"]').length) {
                elExport.val(prevVal);
            }
        }
    }

    syncExportTypeByPerusahaan();

    $("#filter_perusahaan").on("change", function () {
        syncExportTypeByPerusahaan();
        dtList.setPage(1); // balik ke halaman 1, otomatis trigger ajax baru
    });

    let searchThread = null;
    let elSearch = $("#tb-search");
    if (elSearch != null) {
        elSearch.keyup(function (e) {
            if ($(this).val().length < 3 && e.keyCode > 13) {
                return;
            }
            clearTimeout(searchThread);
            searchThread = setTimeout(function () {
                dtList.setFilter("", "like", elSearch.val());
            }, 600);
        });
    }

    let btnExcel = $("#btn_excel");
    btnExcel.on("click", function() {
        let from_date = $("#from_date").val();
        let to_date = $("#to_date").val();
        let export_type = $("#export_type").val(); // Ambil value 1 atau 2 dari dropdown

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
            let url = "";

            let filter_perusahaan = $("#filter_perusahaan").val();
            let queryParams = (filter_perusahaan && filter_perusahaan !== "all") ? "?id_perusahaan=" + filter_perusahaan : "";

            if (export_type == "1") {
                // Jika Monitoring
                url = "/trans/item-transfer/print_excel_lists/" + from_date + "/" + to_date + queryParams;
            } else if (export_type == "2") {
                // Jika Transaksi
                url = "/trans/item-transfer/print_excel_trans/" + from_date + "/" + to_date + queryParams;
            } else if (export_type == "3") {
                // Jika Sisa Transfer CMT
                url = "/trans/item-transfer/print_excel_sisa_cmt/" + from_date + "/" + to_date + queryParams;
            } else if (export_type == "4") {
                // Jika Penerimaan (Gudang Tujuan)
                url = "/trans/item-transfer/print_excel_penerimaan/" + from_date + "/" + to_date + queryParams;
            } else {
                // Jaga-jaga jika tipe belum dipilih
                Swal.fire({
                    text: "Silahkan pilih tipe export!",
                    icon: 'warning',
                    showConfirmButton: false,
                    timer: 2000
                });
                return false;
            }

            window.open(url, '_blank');
        }
    });

    // Handler Cancel Transaksi Transfer (khusus draft)
    $(document).on("click", ".btn-cancel-transfer-row", function (e) {
        e.preventDefault();
        let id = $(this).data("id");
        let kode = $(this).data("kode");

        Swal.fire({
            title: 'Cancel Transaksi Transfer?',
            text: 'Transaksi ' + kode + ' akan diubah statusnya menjadi Canceled dan seluruh kuantiti yang ter-booking akan otomatis dilepaskan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Cancel Transaksi',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $(".preloader").css("opacity", "0.7").show();
                $.ajax({
                    type: "POST",
                    url: "/trans/item-transfer/cancel",
                    data: { id: id },
                    dataType: "json",
                    success: function (res) {
                        $(".preloader").hide().css("opacity", "1");
                        if (res.status) {
                            Swal.fire({
                                icon: 'success',
                                text: res.message,
                                showConfirmButton: false,
                                timer: 1800
                            });
                            dtList.replaceData();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                text: res.message
                            });
                        }
                    },
                    error: function () {
                        $(".preloader").hide().css("opacity", "1");
                        Swal.fire({
                            icon: 'error',
                            text: 'Terjadi kesalahan sistem saat membatalkan transaksi.'
                        });
                    }
                });
            }
        });
    });

    function parseDate(str) {
        // format dd-mm-yyyy
        let parts = str.split("-");
        return new Date(parts[2], parts[1] - 1, parts[0]); 
        // year, monthIndex (0=Jan), day
    }
});