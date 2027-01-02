$(document).ready(function () {
    let dtList = new Tabulator("#dt-list", {
        columns: [
            { title: "Aksi", field: "aksi", headerSort: false, formatter: "html", width: 100 },
            { title: "No. Retur", field: "kode_retur", headerSort: false, width: 145 },
            { title: "Tanggal", field: "tanggal", headerSort: false, width: 130 },
            { title: "No. Receive", field: "rec_no", headerSort: false, width: 145 },
            { title: "No. PO", field: "po_no", headerSort: false, width: 145 },
            { title: "Vendor", field: "nama_vendor", headerSort: false },
            { title: "Total Retur", field: "total_retur", headerSort: false, hozAlign: "right", width: 140 },
            { title: "Status", field: "status", headerSort: false, formatter: "html", hozAlign: "center", width: 180 }
        ],
        layout: "fitColumns",
        ajaxURL: "/purchasing/purchase-return/list",
        placeholder: "Belum ada transaksi Retur Pembelian",
        ajaxConfig: "POST",
        sortMode: "remote",
        filterMode: "remote",
        minHeight: 300,
        ajaxRequesting: function (url, params) {
            params.start = params.size * (params.page - 1);
            params.length = params.size;
        },
        pagination: true,
        paginationMode: "remote",
        paginationSize: 25,
        dataSendParams: { sorters: "order" }
    });

    let searchThread = null;
    $("#tb-search").on("keyup input", function () {
        const q = $.trim($(this).val());
        clearTimeout(searchThread);
        searchThread = setTimeout(function () {
            dtList.setFilter("", "like", q);
        }, 400);
    });
});
