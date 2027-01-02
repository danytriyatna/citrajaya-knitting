$(document).ready(function () {
    let dtList = new Tabulator("#dt-list", {
        columns: [
            {
                title: " ", field: "aksi", headerSort: false, formatter: "html",
                width: "10%"
            },
            
			{
				title: 'PO NO.', field: 'po_no',hozAlign:"left", headerSort:false, sorter: 'string',
				width: "12%", formatter : "html"
			}, 
				
			{
				title: 'PO DATE', field: 'po_date',hozAlign:"left", headerSort:false, sorter: 'string',
				width: "10%",
			}, 
				
			{
				title: 'VENDOR NAME', field: 'nama_vendor',hozAlign:"left", headerSort:false, sorter: 'string',
				width: "20%",
			}, 

            {
				title: 'DUE DATE', field: 'po_date_exp', formatter : "html", align: "center", hozAlign:"left", headerSort:false,
                width: "10%",
			} ,

            {
				title: 'QTY STATUS', field: 'qty', formatter : "html", align: "center",hozAlign:"right", headerSort:false,
                width: "10%",
			},

            {
				title: 'TOTAL', field: 'total', headerSort:false, sorter: 'string', hozAlign:"right",
				width: "10%", formatter : "money",
                formatterParams: {
                    decimal: ",",
                    thousand: ".",
                    symbol: "Rp",  // Simbol mata uang Rupiah
                    precision: 0,   // Tidak ada desimal
                },
			},

            {
				title: 'RETUR', field: 'total_retur', headerSort:false, sorter: 'string', hozAlign:"right",
				width: "10%", formatter : "money",
                formatterParams: {
                    decimal: ",",
                    thousand: ".",
                    symbol: "Rp",
                    precision: 0,
                },
			},

            {
				title: 'PAYMENT', field: 'total_payment', headerSort:false, sorter: 'string',
				width: "10%", formatter: "money",
                formatterParams: {
                    decimal: ",",
                    thousand: ".",
                    symbol: "Rp",  // Simbol mata uang Rupiah
                    precision: 0,   // Tidak ada desimal
                },
			},

            {
				title: 'REMAIN', field: 'sisa', formatter: "money",headerSort:false, sorter: 'string',
                width: "10%", 
                formatterParams: {
                    decimal: ",",
                    thousand: ".",
                    symbol: "Rp",  // Simbol mata uang Rupiah
                    precision: 0,   // Tidak ada desimal
                },
			} ,
            {
				title: 'PAYMENT STATUS', field: 'status', formatter : "html", align: "center", headerSort:false,
                width: "15%",hozAlign:"center",
			},
            {
				title: 'STATUS PO', field: 'approve_status', formatter : "html", align: "left", headerSort:false,
                width: "15%",hozAlign:"left",
			},
				
        ],
        // layout: 'fitColumns',
        ajaxURL: "/purchasing/purchase-order/list",
        placeholder: "Tidak ada data",
        ajaxConfig: "POST",
        ajaxSorting: true,
        ajaxFiltering: false,
        sortMode: "remote",
        filterMode: "remote",
        minHeight: 300,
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
    btnExcel.on("click", function(){
        let from_date = $("#from_date").val();
        let to_date = $("#to_date").val();
        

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
            let url = "/purchasing/purchase-order/print_excel_lists/" + from_date + "/" + to_date;
            window.open(url, "_blank");
        }
    });

    $(document).on("click", ".close-po", function () {
        let id = $(this).data("id");
        let poNo = $(this).data("po") || "";
        Swal.fire({
            title: "Tutup Purchase Order?",
            html: `Apakah Anda yakin ingin menutup <b>${poNo}</b>?<br><small class="text-muted">PO yang ditutup tidak akan tampil lagi di referensi Receive Item maupun Purchase Payment.</small>`,
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#212529",
            cancelButtonColor: "#6c757d",
            confirmButtonText: '<i class="fa fa-lock"></i> Ya, Tutup PO!',
            cancelButtonText: "Batal"
        }).then((result) => {
            if (result.isConfirmed) {
                $.post("/purchasing/purchase-order/set-status", { id: id, status: 2 }, function (res) {
                    if (res.status) {
                        Swal.fire({ icon: "success", title: "Berhasil", text: res.message, timer: 1500, showConfirmButton: false });
                        dtList.setData();
                    } else {
                        Swal.fire("Gagal", res.message || "Gagal mengubah status PO", "error");
                    }
                }, "json").fail(() => Swal.fire("Error", "Terjadi kesalahan sistem", "error"));
            }
        });
    });

    $(document).on("click", ".open-po", function () {
        let id = $(this).data("id");
        let poNo = $(this).data("po") || "";
        Swal.fire({
            title: "Buka Kembali Purchase Order?",
            html: `Apakah Anda ingin membuka kembali <b>${poNo}</b>?<br><small class="text-muted">Status PO akan kembali menjadi Approved dan tampil di referensi.</small>`,
            icon: "question",
            showCancelButton: true,
            confirmButtonColor: "#198754",
            cancelButtonColor: "#6c757d",
            confirmButtonText: '<i class="fa fa-unlock"></i> Ya, Buka PO!',
            cancelButtonText: "Batal"
        }).then((result) => {
            if (result.isConfirmed) {
                $.post("/purchasing/purchase-order/set-status", { id: id, status: 1 }, function (res) {
                    if (res.status) {
                        Swal.fire({ icon: "success", title: "Berhasil", text: res.message, timer: 1500, showConfirmButton: false });
                        dtList.setData();
                    } else {
                        Swal.fire("Gagal", res.message || "Gagal mengubah status PO", "error");
                    }
                }, "json").fail(() => Swal.fire("Error", "Terjadi kesalahan sistem", "error"));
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