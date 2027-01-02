<?php

namespace Modules\Purchasing\Controllers;

use App\Controllers\BaseController;
use Modules\Purchasing\Models\PurchaseReturnModel;

class PurchaseReturn extends BaseController
{
    protected $views = '\Modules\Purchasing\Views';
    protected $urlv  = 'purchasing/purchase-return';
    protected $mReturn;

    public function __construct()
    {
        $this->MOD_ALIAS = 'MOD_TRANSAKSI_PEMBELIAN_RETUR';
        $this->mReturn   = new PurchaseReturnModel();
    }

    public function index()
    {
        if (!$this->auth->loggedIn()) {
            return redirect()->to('/auth/login');
        }
        $this->data['titlehead'] = 'Retur Pembelian';
        return view($this->views . '\purchase_return_list', $this->data);
    }

    public function lists()
    {
        $start   = $this->request->getPost('start');
        $limit   = $this->request->getPost('length');
        $filters = $this->request->getPost('filter');

        $rows = $this->mReturn->getData(null, $start, $limit, null, $filters);
        $totalFiltered = $this->mReturn->getDataCnt($filters);
        $totalData     = $this->mReturn->getDataCnt(null);
        $maxPage       = $limit > 0 ? ceil($totalFiltered / $limit) : 1;

        $data = [];
        foreach ($rows as $row) {
            $idEnc = encrypt($row->id);
            $atrEdit = ['title' => ((int)$row->status === 1 ? 'Lihat' : 'Edit'), 'url' => $this->urlv . '/form/', 'class' => ''];
            $atrDel = null;
            if ((int)$row->status === 0 && $this->_delete) {
                $atrDel = [
                    'title' => 'Hapus',
                    'url' => $this->urlv . '/delete/',
                    'class' => '',
                    'onclick' => "return confirm('Hapus draft Retur Pembelian ini?')",
                ];
            }
            $atrPrint = ['title' => 'Cetak', 'url' => $this->urlv . '/print/', 'class' => '', 'target' => '_blank'];
            $btnAction = btn_action_group($idEnc, $atrEdit, $atrDel, $atrPrint);

            $sisaKredit = max(0, (float)$row->kredit_tersedia - (float)$row->kredit_terpakai);
            $statusHtml = ((int)$row->status === 1)
                ? '<span class="badge bg-success">Approved</span>'
                : '<span class="badge bg-warning text-dark">Draft</span>';
            if ((int)$row->status === 1 && $sisaKredit > 0.001) {
                $statusHtml .= ' <span class="badge bg-info text-dark">Kredit: Rp ' . number_format($sisaKredit, 0, ',', '.') . '</span>';
            }

            $data[] = [
                'aksi' => $btnAction,
                'kode_retur' => $row->kode_retur,
                'tanggal' => fdate_eng_to_ind($row->tanggal),
                'rec_no' => $row->rec_no ?: '-',
                'po_no' => $row->po_no ?: '-',
                'nama_vendor' => $row->nama_vendor ?: '-',
                'total_retur' => 'Rp ' . number_format((float)$row->total_retur, 0, ',', '.'),
                'status' => $statusHtml,
            ];
        }

        return $this->response->setJSON([
            'last_page' => $maxPage,
            'recordsTotal' => $totalData,
            'recordsFiltered' => $totalFiltered,
            'data' => $data,
        ]);
    }

    public function form($idEnc = null)
    {
        if (!$this->auth->loggedIn()) {
            return redirect()->to('/auth/login');
        }
        $id = !empty($idEnc) ? (int)decrypt($idEnc) : 0;
        $header = $id > 0 ? $this->mReturn->getData($id) : null;
        $details = $header ? $this->mReturn->getDetails((int)$header->id) : [];

        $this->data['titlehead'] = $header ? ('Retur Pembelian - ' . $header->kode_retur) : 'Tambah Retur Pembelian';
        $this->data['header']    = $header;
        $this->data['id_header'] = $header ? (int)$header->id : 0;
        $this->data['details']   = $details;
        return view($this->views . '\purchase_return_form', $this->data);
    }

    public function receiveList()
    {
        if (!$this->auth->loggedIn()) {
            return $this->response->setJSON(['status' => false, 'data' => []]);
        }
        $q = trim((string)$this->request->getGet('q'));
        return $this->response->setJSON([
            'status' => true,
            'data' => $this->mReturn->getApprovedReceives($q),
        ]);
    }

    public function receiveItems($idReceive)
    {
        if (!$this->auth->loggedIn()) {
            return $this->response->setJSON(['status' => false, 'data' => []]);
        }
        $excludeId = (int)$this->request->getGet('exclude_id') ?: null;
        return $this->response->setJSON([
            'status' => true,
            'data' => $this->mReturn->getReceiveItemsAvailable((int)$idReceive, $excludeId),
        ]);
    }

    public function save()
    {
        if (!$this->auth->loggedIn()) {
            return $this->response->setJSON(['status' => false, 'message' => 'Sesi berakhir.']);
        }
        $id        = (int)$this->request->getPost('id_header');
        $idReceive = (int)$this->request->getPost('id_receive');
        $idPo      = (int)$this->request->getPost('id_po');
        $idVendor  = (int)$this->request->getPost('id_vendor');
        $tanggal   = $this->request->getPost('tanggal') ?: date('Y-m-d');
        $ket       = $this->request->getPost('keterangan');
        $items     = json_decode((string)$this->request->getPost('items_json'), true) ?: [];

        if ($id <= 0 && ($idReceive <= 0 || $idPo <= 0 || $idVendor <= 0)) {
            return $this->response->setJSON(['status' => false, 'message' => 'Referensi Receive Item wajib dipilih.']);
        }

        try {
            $res = $this->mReturn->saveDraft($id, [
                'id_receive' => $idReceive,
                'id_po' => $idPo,
                'id_vendor' => $idVendor,
                'tanggal' => $tanggal,
                'keterangan' => $ket,
            ], $items, (int)$this->get_userid());

            $this->mcommon->setLog($this->get_userid(), $this->MOD_ALIAS, $res['id'], "Simpan Draft Retur Pembelian {$res['kode_retur']}");
            return $this->response->setJSON([
                'status' => true,
                'id_header' => $res['id'],
                'kode_retur' => $res['kode_retur'],
                'redirect_url' => base_url('purchasing/purchase-return/form/' . encrypt($res['id'])),
                'message' => "Draft {$res['kode_retur']} berhasil disimpan.",
            ]);
        } catch (\Throwable $e) {
            return $this->response->setJSON(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function approve()
    {
        if (!$this->auth->loggedIn()) {
            return $this->response->setJSON(['status' => false, 'message' => 'Sesi berakhir.']);
        }
        $id = (int)$this->request->getPost('id_header');
        if ($id <= 0) {
            return $this->response->setJSON(['status' => false, 'message' => 'Simpan Draft terlebih dahulu sebelum Approve.']);
        }
        try {
            $res = $this->mReturn->approveReturn($id, (int)$this->get_userid());
            $this->mcommon->setLog($this->get_userid(), $this->MOD_ALIAS, $id, "Approve Retur Pembelian {$res['kode_retur']}");
            $msg = "Retur {$res['kode_retur']} berhasil di-Approve.";
            if ($res['kredit_tersedia'] > 0) {
                $msg .= " Sisa kredit Rp " . number_format($res['kredit_tersedia'], 0, ',', '.') . " tersedia untuk dialokasikan ke PO berikutnya.";
            }
            return $this->response->setJSON(['status' => true, 'message' => $msg]);
        } catch (\Throwable $e) {
            return $this->response->setJSON(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function print($idEnc = null)
    {
        if (!$this->auth->loggedIn()) {
            return redirect()->to('/auth/login');
        }
        $id = !empty($idEnc) ? (int)decrypt($idEnc) : 0;
        $hdr = $id > 0 ? $this->mReturn->getData($id) : null;
        if (!$hdr || (int)$hdr->active !== 1) {
            return redirect()->to('/purchasing/purchase-return');
        }
        $this->data['header']  = $hdr;
        $this->data['details'] = $this->mReturn->getDetails($id);

        $html = view($this->views . '\purchase_return_print', $this->data);
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->loadHtml($html);
        $dompdf->render();
        $dompdf->stream("retur_pembelian_{$hdr->kode_retur}.pdf", ['Attachment' => false]);
        exit;
    }

    public function delete($idEnc = null)
    {
        if (!$this->auth->loggedIn()) {
            return redirect()->to('/auth/login');
        }
        $id = !empty($idEnc) ? (int)decrypt($idEnc) : 0;
        if ($id > 0) {
            $hdr = $this->mReturn->getData($id);
            if ($hdr && (int)$hdr->status === 0) {
                $this->db->table('trans_purchase_return_header')->where('id', $id)->update([
                    'active' => 0,
                    'updated_by' => (int)$this->get_userid(),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
        return redirect()->to('/purchasing/purchase-return');
    }
}
