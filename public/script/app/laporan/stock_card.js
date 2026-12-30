let dtList = new Tabulator("#dt-list", {
    pagination: true,
    paginationSize: 100,
    paginationButtonCount: 5,
    paginationCounter: "rows",
    columns: [
        { title: "Tanggal", field: "tanggal" },
        { title: "Transaksi", field: "transaksi", hozAlign: "left" },
        { title: "No. Transaksi", field: "kode_transaksi", hozAlign: "left" },
        { title: "Unit", field: "nama_satuan", hozAlign: "left" },
        { title: "Lot", field: "lot_no", hozAlign: "left" },
        { title: "Pack", field: "pack_name", hozAlign: "left" },
        {
            title: "Qty<br>Awal", field: "qty_awal", hozAlign: "right", headerHozAlign: "right",
            formatter: "money",
            formatterParams: { decimal: ",", thousand: ".", precision: 2 },
        },
        {
            title: "Qty<br>Masuk", field: "masuk", hozAlign: "right", headerHozAlign: "right",
            formatter: "money",
            formatterParams: { decimal: ",", thousand: ".", precision: 2 },
            bottomCalc: "sum",
            bottomCalcFormatter: "money",
            bottomCalcFormatterParams: {
                decimal: ",",
                thousand: ".",
                precision: 2,  // ✅ 2 angka di belakang koma
            },
        },
        {
            title: "Qty<br>Keluar", field: "keluar", hozAlign: "right", headerHozAlign: "right",
            formatter: "money",
            formatterParams: { decimal: ",", thousand: ".", precision: 2 },
            bottomCalc: "sum",
            bottomCalcFormatter: "money",
            bottomCalcFormatterParams: {
                decimal: ",",
                thousand: ".",
                precision: 2,  // ✅ 2 angka di belakang koma
            },
        },
        {
            title: "Qty<br>Akhir", field: "qty_akhir", hozAlign: "right", headerHozAlign: "right",
            formatter: "money",
            formatterParams: { decimal: ",", thousand: ".", precision: 2 },
        },
        { title: "Nilai", field: "price", hozAlign: "right", headerHozAlign: "right", formatter: "money" },
        { title: "Jumlah", field: "jumlah", hozAlign: "right", headerHozAlign: "right", bottomCalc: 'sum', formatter: "money", bottomCalcFormatter: 'money' },
    ],
    locale: 'id',
    layout: 'fitDataFill',
    placeholder: "Tidak ada data",
});

let dtListBarang = new Tabulator("#dt-list-barang", {
    columns: [
        {
            title: "ID Barang", field: "id", headerSort: false,
            width: "15%", visible: false
        },
        {
            title: "Kode Barang", field: "kode_barang", headerSort: false,
            width: "20%"
        },
        {
            title: "Nama Barang", field: "nama_barang", headerSort: false,
            width: "30%"
        },
        {
            title: "Jenis Barang", field: "nama_jenis_barang", headerSort: false,
            width: "25%"
        },
        {
            title: "Stok Minimum", field: "stok_minimum", headerSort: false,
            width: "15%", visible: false
        },
        {
            title: "Satuan", field: "nama_satuan", headerSort: false,
            width: "10%"
        },
        {
            title: "Harga Satuan", visible: false, field: "harga_satuan", headerSort: false,
            width: "15%", formatter: "money", formatterParams: {
                decimal: ",",
                thousand: ".",
                symbol: "Rp",  // Simbol mata uang Rupiah
                precision: 0,   // Tidak ada desimal
            }, hozAlign: "right",
        },

        {
            title: "Keterangan", field: "keterangan", formatter: "html", headerSort: false,
            width: "15%"
        },
    ],
    locale: 'id',
    ajaxURL: "/master-data/barang/list",
    ajaxConfig: "POST",
    sortMode: "remote",
    filterMode: "remote",
    selectableRows: true,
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
    selectable: false,
});


let searchThread = null;
let elSearch = $("#tb-search");
if (elSearch != null) {
    elSearch.on("keyup", function (e) {
        if ($(this).val().length < 3 && e.keyCode > 13) {
            return;
        }
        clearTimeout(searchThread);
        searchThread = setTimeout(function () {
            dtListBarang.setFilter("", "like", elSearch.val());
        }, 600);
    });
}

dtListBarang.on("rowClick", function (e, row) {
    var kodeBarang = row._row.data.kode_barang.replace(/<[^>]*>/g, '');
    var idBarang = row._row.data.id;
    var namaBarang = row._row.data.nama_barang.replace(/<[^>]*>/g, '');
    $('#filter_barang_id').val(idBarang)
    $("#filter_barang").val(`${kodeBarang} - ${namaBarang}`);
    $("#modal-barang").modal("hide");
})

$("#filter_barang").click(function () {
    setTimeout(() => {
        dtListBarang.redraw(true)
    }, 500);
    $("#modal-barang").modal("show");
    dtListBarang.deselectRow();
});

$("#btn-tampilkan").click(function () {
    // Barang wajib dipilih (Stock Card pada dasarnya laporan per-item).
    // Gudang/Bulan/Tahun boleh dikosongkan (opsi "Semua ...") - backend sudah
    // mendukung filter opsional untuk ketiganya.
    if ($("#filter_barang_id").val() == "") {
        Swal.fire({
            title: 'Warning',
            text: 'Barang harus dipilih',
            icon: 'warning',
        })
        return false
    }
    getDataLaporan()
});

$("#btn-reset").click(function () {
    $("#filter_barang").val("");
    $("#filter_barang_id").val("");
    const selectGudang = document.getElementById("filter_gudang");
    let defaultGudangVal = "";
    if (selectGudang) {
        let userPerusahaan = parseInt($(selectGudang).attr("data-user-perusahaan")) || 1;
        let optTarget = null;
        if (userPerusahaan === 2) {
            optTarget = Array.from(selectGudang.options).find(opt => opt.text.trim().toUpperCase() === "CITRA KNITT" || opt.value == "60");
        } else {
            optTarget = Array.from(selectGudang.options).find(opt => opt.text.trim().toLowerCase() === "gudang utama" || opt.value == "1");
        }
        if (optTarget) defaultGudangVal = optTarget.value;
    }
    $("#filter_gudang").val(defaultGudangVal).trigger("change");
    $("#filter_tahun").val("").trigger("change");
    $("#filter_bulan").val("").trigger("change");
});

let allStockRows = [];
let globalTotalAwal = 0;
let globalTotalAkhir = 0;
let lotAwalMap = {};

function getDataLaporan() {
    $.ajax({
        url: `/laporan/stock-card/list?filter_barang_id=${$('#filter_barang_id').val()}&tahun=${$('#filter_tahun').val()}&bulan=${$('#filter_bulan').val()}&filter_gudang_id=${$('#filter_gudang').val()}`,
        type: 'GET',
        dataType: 'json',
        success: function (data) {
            globalTotalAwal = parseFloat(data.total_awal) || 0;
            globalTotalAkhir = parseFloat(data.total_akhir) || 0;
            lotAwalMap = data.lot_awal_map || {};
            allStockRows = Array.isArray(data.data) ? data.data : [];

            applyDetailSearchFilter();
        },
        error: function (xhr, status, error) {
            console.error('Error fetching data:', error);
        }
    });
}

function applyDetailSearchFilter() {
    const val = ($("#tb-search-detail").val() || "").trim().toLowerCase();
    if (val === "") {
        $("#total_awal").val(globalTotalAwal.toFixed(2));
        $("#total_akhir").val(globalTotalAkhir.toFixed(2));
        dtList.setData(allStockRows);
        setTimeout(() => dtList.redraw(true), 200);
        return;
    }

    const filtered = allStockRows.filter(function (row) {
        const kodeTrx = (row.kode_transaksi || "").toString().toLowerCase();
        const lotNo = (row.lot_no || "").toString().toLowerCase();
        return kodeTrx.includes(val) || lotNo.includes(val);
    });

    // Cek apakah semua baris hasil filter cocok berdasarkan lot_no (bukan potongan per nomor transaksi)
    const isLotFilter = filtered.length > 0 && filtered.every(function (row) {
        return (row.lot_no || "").toString().trim().toLowerCase().includes(val);
    });

    let sumMasuk = 0;
    let sumKeluar = 0;
    const uniqueLots = new Set();
    filtered.forEach(function (row) {
        sumMasuk += parseFloat(row.masuk) || 0;
        sumKeluar += parseFloat(row.keluar) || 0;
        const lotKey = ((row.lot_no || "").toString().trim()) || "-";
        uniqueLots.add(lotKey);
    });

    if (isLotFilter) {
        let dynAwal = 0;
        uniqueLots.forEach(function (lotKey) {
            dynAwal += parseFloat(lotAwalMap[lotKey]) || 0;
        });

        let running = dynAwal;
        const recalculatedRows = filtered.map(function (row) {
            const m = parseFloat(row.masuk) || 0;
            const k = parseFloat(row.keluar) || 0;
            const rowAwal = running;
            running = running + m - k;
            return Object.assign({}, row, {
                qty_awal: rowAwal.toFixed(2),
                qty_akhir: running.toFixed(2)
            });
        });

        $("#total_awal").val(dynAwal.toFixed(2));
        $("#total_akhir").val(running.toFixed(2));
        dtList.setData(recalculatedRows);
    } else {
        $("#total_awal").val("0.00");
        $("#total_akhir").val((sumMasuk - sumKeluar).toFixed(2));
        dtList.setData(filtered);
    }
    setTimeout(() => dtList.redraw(true), 200);
}

// Pencarian detail tabel berdasarkan Nomor Transaksi dan Nomor Lot (dukung ketik & copas)
let searchDetailThread = null;
let elSearchDetail = $("#tb-search-detail");
if (elSearchDetail.length > 0) {
    elSearchDetail.on("keyup input", function () {
        clearTimeout(searchDetailThread);
        searchDetailThread = setTimeout(applyDetailSearchFilter, 250);
    });
}

document.addEventListener("DOMContentLoaded", function () {
    const selectGudang = document.getElementById("filter_gudang");
    const selectBulan = document.getElementById("filter_bulan");
    const selectTahun = document.getElementById("filter_tahun");

    // Set default gudang berdasarkan perusahaan user login:
    // Jika Perusahaan ID 2 (Citra Knitt) -> Default: CITRA KNITT
    // Jika Perusahaan ID 1 / lainnya -> Default: Gudang Utama
    if (selectGudang) {
        let userPerusahaan = parseInt($(selectGudang).attr("data-user-perusahaan")) || 1;
        let optTarget = null;
        if (userPerusahaan === 2) {
            optTarget = Array.from(selectGudang.options).find(opt => opt.text.trim().toUpperCase() === "CITRA KNITT" || opt.value == "60");
        } else {
            optTarget = Array.from(selectGudang.options).find(opt => opt.text.trim().toLowerCase() === "gudang utama" || opt.value == "1");
        }
        if (optTarget) {
            $(selectGudang).val(optTarget.value).trigger("change");
        }
    }

    const now = new Date();
    const bulanSekarang = now.getMonth() + 1; // getMonth() = 0–11
    const tahunSekarang = now.getFullYear();

    // Set bulan jika opsi tersedia
    if (selectBulan.querySelector(`option[value="${bulanSekarang}"]`)) {
        selectBulan.value = bulanSekarang;
        selectBulan.dispatchEvent(new Event('change', { bubbles: true }));
    }

    // Set tahun jika opsi tersedia
    if (selectTahun.querySelector(`option[value="${tahunSekarang}"]`)) {
        selectTahun.value = tahunSekarang;
        selectTahun.dispatchEvent(new Event('change', { bubbles: true }));
    }
});