<?php

namespace Modules\Transaction\Controllers;

use App\Controllers\BaseController;
use Modules\Transaction\Models\StockOpnameModel;
use Modules\Referensi\Models\GudangModel;
use Modules\Referensi\Models\JenisBarangModel;

class StockOpname extends BaseController
{
    protected $views = '\Modules\Transaction\Views';
    protected $urlv  = 'trans/stock-opname';
    protected $mOpname;
    protected $mGudang;
    protected $mJenisBarang;

    public function __construct()
    {
        $this->MOD_ALIAS    = "MOD_TRANSAKSI_STOCK_OPNAME";
        $this->mOpname      = new StockOpnameModel();
        $this->mGudang      = new GudangModel();
        $this->mJenisBarang = new JenisBarangModel();
    }

    public function index()
    {
        if (!$this->auth->loggedIn()) {
            return redirect()->to('/auth/login');
        }
        $this->data['titlehead'] = "Stock Opname";
        return view($this->views . '\stock_opname_list', $this->data);
    }

    public function lists()
    {
        $start   = $this->request->getPost('start');
        $limit   = $this->request->getPost('length');
        $filters = $this->request->getPost('filters');
        $order   = $this->request->getPost('order');

        $results = $this->mOpname->getData(null, $start, $limit, $order, $filters);
        $totalfiltered = $this->mOpname->getDataCnt($filters);
        $totaldata = $this->mOpname->getDataCnt(null);
        $maxpage = $limit > 0 ? ceil($totalfiltered / $limit) : 1;

        $data = [];
        foreach ($results as $row) {
            $idEnc = encrypt($row->id);
            $atr_edit = ['title' => ((int)$row->status === 1 ? 'Lihat' : 'Edit'), 'url' => $this->urlv . '/form/', 'class' => ''];
            $atr_del = null;
            if ((int)$row->status === 0 && $this->_delete) {
                $atr_del = [
                    'title' => 'Hapus',
                    'url' => $this->urlv . '/delete/',
                    'class' => '',
                    'onclick' => "return confirm('Hapus draft Stock Opname ini?')",
                ];
            }
            $atr_print = [
                'title' => 'Cetak',
                'url' => $this->urlv . '/print/',
                'class' => '',
                'target' => '_blank',
            ];
            $btnAction = btn_action_group($idEnc, $atr_edit, $atr_del, $atr_print);
            $statusHtml = ((int)$row->status === 1)
                ? '<span class="badge bg-success">Approved</span>'
                : '<span class="badge bg-warning text-dark">Draft</span>';

            $data[] = [
                'aksi' => $btnAction,
                'kode_opname' => $row->kode_opname,
                'tanggal' => fdate_eng_to_ind($row->tanggal),
                'nama_gudang' => $row->nama_gudang,
                'nama_jenis_barang' => $row->nama_jenis_barang,
                'jml_selisih' => (int)$row->jml_selisih,
                'keterangan' => $row->keterangan ?: '-',
                'status' => $statusHtml,
            ];
        }

        return $this->response->setJSON([
            'last_page' => $maxpage,
            'recordsTotal' => $totaldata,
            'recordsFiltered' => $totalfiltered,
            'data' => $data,
        ]);
    }

    public function form($idEnc = null)
    {
        if (!$this->auth->loggedIn()) {
            return redirect()->to('/auth/login');
        }

        $id = !empty($idEnc) ? (int)decrypt($idEnc) : 0;
        $header = $id > 0 ? $this->mOpname->getData($id) : null;

        $this->data['titlehead'] = $header ? ("Stock Opname - " . $header->kode_opname) : "Tambah Stock Opname";
        $this->data['header'] = $header;
        $this->data['id_header'] = $header ? (int)$header->id : 0;
        $this->data['gudang_list'] = $this->mGudang->where('active', 1)->orderBy('id', 'ASC')->findAll();
        $this->data['jenis_barang_list'] = $this->mJenisBarang->where('active', 1)->orderBy('nama_jenis_barang', 'ASC')->findAll();
        $this->data['cur_bulan'] = $header ? (int)$header->bulan : (int)date('n');
        $this->data['cur_tahun'] = $header ? (int)$header->tahun : (int)date('Y');
        $this->data['cur_tanggal'] = $header ? $header->tanggal : date('Y-m-d');
        $this->data['user_perusahaan'] = (int)(session()->get('id_perusahaan') ?: 1);
        $this->data['can_approve'] = in_array((int)session()->get('role_id'), [1, 2, 4], true);

        return view($this->views . '\stock_opname_form', $this->data);
    }

    public function loadStock()
    {
        if (!$this->auth->loggedIn()) {
            return $this->response->setJSON(['status' => false, 'message' => 'Sesi berakhir.']);
        }

        $idHeader = (int)$this->request->getPost('id_header');
        $idGudang = (int)$this->request->getPost('id_gudang');
        $idJenis  = $this->request->getPost('id_jenis_barang');
        $idJenis  = !empty($idJenis) ? (int)$idJenis : null;

        // Bulan & Tahun selalu terkunci ke periode dokumen (atau bulan/tahun berjalan jika baru)
        if ($idHeader > 0) {
            $hdr = $this->mOpname->getData($idHeader);
            if ($hdr) {
                $tahun = (int)$hdr->tahun;
                $bulan = (int)$hdr->bulan;
                $idGudang = (int)$hdr->id_gudang;
                $idJenis = !empty($hdr->id_jenis_barang) ? (int)$hdr->id_jenis_barang : null;
            } else {
                $tahun = (int)date('Y');
                $bulan = (int)date('n');
            }
        } else {
            $tahun = (int)date('Y');
            $bulan = (int)date('n');
        }

        if ($idGudang <= 0) {
            return $this->response->setJSON(['status' => false, 'message' => 'Gudang harus dipilih.']);
        }

        $rows = $this->mOpname->getOpnameItems($idGudang, $idJenis, $tahun, $bulan, $idHeader ?: null);

        return $this->response->setJSON([
            'status' => true,
            'data' => $rows,
        ]);
    }

    public function autoSaveItem()
    {
        if (!$this->auth->loggedIn()) {
            return $this->response->setJSON(['status' => false, 'message' => 'Sesi berakhir.']);
        }

        $idHeader = (int)$this->request->getPost('id_header');
        $idGudang = (int)$this->request->getPost('id_gudang');
        $idJenis  = $this->request->getPost('id_jenis_barang');
        $idJenis  = !empty($idJenis) ? (int)$idJenis : null;
        $tanggal  = $this->request->getPost('tanggal') ?: date('Y-m-d');
        $ketHdr   = $this->request->getPost('keterangan_header');

        // Kunci bulan & tahun ke bulan/tahun berjalan untuk dokumen baru
        $tahun = (int)date('Y');
        $bulan = (int)date('n');

        $headerInput = [
            'id_header' => $idHeader,
            'tanggal' => $tanggal,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'id_gudang' => $idGudang,
            'id_jenis_barang' => $idJenis,
            'keterangan' => $ketHdr,
        ];

        $itemInput = [
            'id_barang' => (int)$this->request->getPost('id_barang'),
            'lot_no' => $this->request->getPost('lot_no'),
            'pack_id' => (int)$this->request->getPost('pack_id'),
            'qty_sistem' => (float)$this->request->getPost('qty_sistem'),
            'qty_fisik' => (float)$this->request->getPost('qty_fisik'),
            'price' => (float)$this->request->getPost('price'),
            'keterangan' => $this->request->getPost('keterangan_item'),
        ];

        try {
            $res = $this->mOpname->upsertDraftItem($headerInput, $itemInput, (int)$this->get_userid());
            return $this->response->setJSON([
                'status' => true,
                'data' => $res,
                'message' => 'Tersimpan otomatis',
            ]);
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'status' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function saveHeader()
    {
        if (!$this->auth->loggedIn()) {
            return $this->response->setJSON(['status' => false, 'message' => 'Sesi berakhir.']);
        }
        $idHeader = (int)$this->request->getPost('id_header');
        $tanggal  = $this->request->getPost('tanggal') ?: date('Y-m-d');
        $ket      = $this->request->getPost('keterangan');
        $idGudang = (int)$this->request->getPost('id_gudang');
        $idJenis  = $this->request->getPost('id_jenis_barang');
        $idJenis  = ($idJenis !== null && $idJenis !== '') ? (int)$idJenis : null;
        $now      = date('Y-m-d H:i:s');
        $userId   = (int)$this->get_userid();

        if ($idHeader <= 0) {
            if ($idGudang <= 0) {
                return $this->response->setJSON(['status' => false, 'message' => 'Gudang wajib dipilih.']);
            }
            $kode = $this->mOpname->generete_kode();
            $this->db->table('trans_stock_opname_header')->insert([
                'kode_opname' => $kode,
                'tanggal' => $tanggal,
                'bulan' => (int)date('n'),
                'tahun' => (int)date('Y'),
                'id_gudang' => $idGudang,
                'id_jenis_barang' => $idJenis,
                'keterangan' => $ket,
                'status' => 0,
                'active' => 1,
                'created_by' => $userId,
                'created_at' => $now,
            ]);
            $idHeader = (int)$this->db->insertID();
            $this->mcommon->setLog($userId, $this->MOD_ALIAS, $idHeader, "Simpan Draft Stock Opname {$kode}");
            return $this->response->setJSON([
                'status' => true,
                'id_header' => $idHeader,
                'kode_opname' => $kode,
                'redirect_url' => base_url('trans/stock-opname/form/' . encrypt($idHeader)),
                'print_url' => base_url('trans/stock-opname/print/' . encrypt($idHeader)),
                'message' => "Draft {$kode} berhasil disimpan.",
            ]);
        }

        $hdr = $this->mOpname->getData($idHeader);
        if (!$hdr || (int)$hdr->status !== 0) {
            return $this->response->setJSON(['status' => false, 'message' => 'Dokumen sudah Approved atau tidak ditemukan.']);
        }

        $this->db->table('trans_stock_opname_header')->where('id', $idHeader)->update([
            'tanggal' => $tanggal,
            'keterangan' => $ket,
            'updated_by' => $userId,
            'updated_at' => $now,
        ]);
        return $this->response->setJSON([
            'status' => true,
            'id_header' => $idHeader,
            'kode_opname' => $hdr->kode_opname,
            'redirect_url' => base_url('trans/stock-opname/form/' . encrypt($idHeader)),
            'print_url' => base_url('trans/stock-opname/print/' . encrypt($idHeader)),
            'message' => "Draft {$hdr->kode_opname} berhasil disimpan.",
        ]);
    }

    public function approve()
    {
        if (!$this->auth->loggedIn()) {
            return $this->response->setJSON(['status' => false, 'message' => 'Sesi berakhir.']);
        }
        if (!in_array((int)session()->get('role_id'), [1, 2, 4], true)) {
            return $this->response->setJSON(['status' => false, 'message' => 'Hanya Superadmin, Admin Aplikasi, dan Admin Keuangan yang dapat melakukan Approve Stock Opname.']);
        }

        $idHeader = (int)$this->request->getPost('id_header');
        if ($idHeader <= 0) {
            return $this->response->setJSON(['status' => false, 'message' => 'Belum ada perubahan stok yang disimpan pada dokumen ini.']);
        }

        try {
            $res = $this->mOpname->approveOpname($idHeader, (int)$this->get_userid());
            $this->mcommon->setLog($this->get_userid(), $this->MOD_ALIAS, $idHeader, "Approve Stock Opname {$res['kode_opname']} ({$res['posted_count']} item selisih)");
            return $this->response->setJSON([
                'status' => true,
                'message' => "Stock Opname {$res['kode_opname']} berhasil di-Approve ({$res['posted_count']} item selisih diposting ke kartu stok).",
            ]);
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'status' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function print($idEnc = null)
    {
        if (!$this->auth->loggedIn()) {
            return redirect()->to('/auth/login');
        }
        $id = !empty($idEnc) ? (int)decrypt($idEnc) : 0;
        if ($id <= 0) {
            return redirect()->to('/trans/stock-opname');
        }

        $hdr = $this->mOpname->getData($id);
        if (!$hdr || (int)$hdr->active !== 1) {
            return redirect()->to('/trans/stock-opname');
        }

        $details = $this->mOpname->getPrintDetails($id);
        $this->data['header']  = $hdr;
        $this->data['details'] = $details;

        $html = view($this->views . '\stock_opname_print', $this->data);

        $dompdf = new \Dompdf\Dompdf();
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->loadHtml($html);
        $dompdf->render();
        $dompdf->stream("stock_opname_{$hdr->kode_opname}.pdf", ['Attachment' => false]);
        exit;
    }

    public function printWorksheet()
    {
        if (!$this->auth->loggedIn()) {
            return redirect()->to('/auth/login');
        }

        $itemsJson  = (string)$this->request->getPost('items_json');
        $items      = json_decode($itemsJson, true);
        if (!is_array($items)) {
            $items = [];
        }

        $idGudang   = (int)$this->request->getPost('id_gudang');
        $idJenis    = (int)$this->request->getPost('id_jenis_barang');
        $tanggal    = $this->request->getPost('tanggal') ?: date('Y-m-d');
        $kodeOpname = trim((string)$this->request->getPost('kode_opname')) ?: 'Draft Baru';
        $ket        = trim((string)$this->request->getPost('keterangan')) ?: '-';
        $bulan      = (int)$this->request->getPost('bulan') ?: (int)date('n');
        $tahun      = (int)$this->request->getPost('tahun') ?: (int)date('Y');

        $gudangRow = $idGudang > 0 ? $this->mGudang->find($idGudang) : null;
        $jenisRow  = $idJenis > 0 ? $this->mJenisBarang->find($idJenis) : null;

        $this->data['meta'] = [
            'kode_opname' => $kodeOpname,
            'tanggal' => $tanggal,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'nama_gudang' => is_array($gudangRow) ? ($gudangRow['nama_gudang'] ?? '-') : ($gudangRow->nama_gudang ?? '-'),
            'nama_jenis_barang' => $idJenis > 0
                ? (is_array($jenisRow) ? ($jenisRow['nama_jenis_barang'] ?? '-') : ($jenisRow->nama_jenis_barang ?? '-'))
                : 'Semua Jenis Barang',
            'keterangan' => $ket,
        ];
        $this->data['items'] = $items;

        $html = view($this->views . '\stock_opname_worksheet_print', $this->data);

        $dompdf = new \Dompdf\Dompdf();
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->loadHtml($html);
        $dompdf->render();
        $dompdf->stream("kertas_kerja_stock_opname.pdf", ['Attachment' => false]);
        exit;
    }

    public function cancel()
    {
        if (!$this->auth->loggedIn()) {
            return $this->response->setJSON(['status' => false, 'message' => 'Sesi habis, silakan login ulang.']);
        }
        $id = (int)$this->request->getPost('id_header');
        if ($id <= 0) {
            return $this->response->setJSON(['status' => true, 'message' => 'Penginputan dibatalkan.']);
        }
        $hdr = $this->mOpname->getData($id);
        if (!$hdr) {
            return $this->response->setJSON(['status' => false, 'message' => 'Dokumen tidak ditemukan.']);
        }
        if ((int)$hdr->status === 1) {
            return $this->response->setJSON(['status' => false, 'message' => 'Dokumen sudah di-Approve dan tidak dapat dibatalkan.']);
        }
        $this->db->table('trans_stock_opname_header')->where('id', $id)->update([
            'active' => 0,
            'updated_by' => (int)$this->get_userid(),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->mcommon->setLog($this->get_userid(), $this->MOD_ALIAS, $id, "Batalkan Draft Stock Opname {$hdr->kode_opname}");
        return $this->response->setJSON(['status' => true, 'message' => "Draft {$hdr->kode_opname} berhasil dibatalkan."]);
    }

    public function delete($idEnc = null)
    {
        if (!$this->auth->loggedIn()) {
            return redirect()->to('/auth/login');
        }
        $id = !empty($idEnc) ? (int)decrypt($idEnc) : 0;
        if ($id > 0) {
            $hdr = $this->mOpname->getData($id);
            if ($hdr && (int)$hdr->status === 0) {
                $this->db->table('trans_stock_opname_header')->where('id', $id)->update([
                    'active' => 0,
                    'updated_by' => (int)$this->get_userid(),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
        return redirect()->to('/trans/stock-opname');
    }
}
