$(document).ready(function () {
    let dtList = new Tabulator("#dt-list", {
        columns: [
            { title: "Aksi", field: "aksi", headerSort: false, formatter: "html", width: 100 },
            { title: "No. Opname", field: "kode_opname", headerSort: false, width: 150 },
            { title: "Tanggal", field: "tanggal", headerSort: false, width: 140 },
            { title: "Gudang", field: "nama_gudang", headerSort: false, width: 180 },
            { title: "Jenis Barang", field: "nama_jenis_barang", headerSort: false, width: 180 },
            { title: "Item Selisih", field: "jml_selisih", headerSort: false, hozAlign: "center", width: 110 },
            { title: "Keterangan", field: "keterangan", headerSort: false },
            { title: "Status", field: "status", headerSort: false, formatter: "html", hozAlign: "center", width: 110 }
        ],
        layout: "fitColumns",
        ajaxURL: "/trans/stock-opname/list",
        placeholder: "Belum ada dokumen Stock Opname",
        ajaxConfig: "POST",
        ajaxSorting: true,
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
