<?php

namespace Modules\Purchasing\Models;

use Modules\Laporan\Models\LaporanPersediaanModel;

class PurchaseReturnModel extends \App\Models\PrModel
{
    protected $table  = 'trans_purchase_return_header';
    protected $table2 = 'trans_purchase_return_detail';
    protected $primaryKey = 'id';

    public function generateKode(): string
    {
        $prefix = 'RPO' . date('ym');
        $row = $this->db->query("
            SELECT kode_retur
            FROM trans_purchase_return_header
            WHERE kode_retur LIKE ?
            ORDER BY id DESC
            LIMIT 1
        ", [$prefix . '%'])->getRow();

        $next = 1;
        if (!empty($row->kode_retur)) {
            $next = ((int)substr($row->kode_retur, strlen($prefix))) + 1;
        }
        return $prefix . str_pad((string)$next, 5, '0', STR_PAD_LEFT);
    }

    public function getData($id = null, $offset = null, $limit = null, $order = null, $filters = null)
    {
        $builder = $this->db->table($this->table . ' h');
        $builder->select("
            h.*, rh.rec_no, po.po_no, rv.nama AS nama_vendor,
            COALESCE((SELECT COUNT(1) FROM trans_purchase_return_detail d WHERE d.id_header = h.id AND d.active = 1 AND d.qty_retur > 0), 0) AS jml_item
        ", false);
        $builder->join('trans_receive_header rh', 'rh.id = h.id_receive', 'left');
        $builder->join('trans_po_header po', 'po.id = h.id_po', 'left');
        $builder->join('ref_vendor rv', 'rv.id = h.id_vendor', 'left');

        if (!empty($id)) {
            $builder->where('h.id', (int)$id);
            return $builder->get()->getRow();
        }

        $builder->where('h.active', 1);
        $q = (!empty($filters) && is_array($filters) && isset($filters[0]['value'])) ? trim((string)$filters[0]['value']) : '';
        if ($q !== '') {
            $builder->groupStart();
            $builder->where('LOWER(h.kode_retur) LIKE', strtolower("%{$q}%"));
            $builder->orWhere('LOWER(COALESCE(rh.rec_no, \'\')) LIKE', strtolower("%{$q}%"));
            $builder->orWhere('LOWER(COALESCE(po.po_no, \'\')) LIKE', strtolower("%{$q}%"));
            $builder->orWhere('LOWER(COALESCE(rv.nama, \'\')) LIKE', strtolower("%{$q}%"));
            $builder->groupEnd();
        }

        $builder->orderBy('h.id', 'DESC');
        if ($limit !== null && (int)$limit > 0) {
            $builder->limit((int)$limit, (int)($offset ?? 0));
        }
        return $builder->get()->getResult();
    }

    public function getDataCnt($filters = null): int
    {
        $builder = $this->db->table($this->table . ' h');
        $builder->select('COUNT(1) AS _cnt', false);
        $builder->join('trans_receive_header rh', 'rh.id = h.id_receive', 'left');
        $builder->join('trans_po_header po', 'po.id = h.id_po', 'left');
        $builder->join('ref_vendor rv', 'rv.id = h.id_vendor', 'left');
        $builder->where('h.active', 1);

        $q = (!empty($filters) && is_array($filters) && isset($filters[0]['value'])) ? trim((string)$filters[0]['value']) : '';
        if ($q !== '') {
            $builder->groupStart();
            $builder->where('LOWER(h.kode_retur) LIKE', strtolower("%{$q}%"));
            $builder->orWhere('LOWER(COALESCE(rh.rec_no, \'\')) LIKE', strtolower("%{$q}%"));
            $builder->orWhere('LOWER(COALESCE(po.po_no, \'\')) LIKE', strtolower("%{$q}%"));
            $builder->orWhere('LOWER(COALESCE(rv.nama, \'\')) LIKE', strtolower("%{$q}%"));
            $builder->groupEnd();
        }

        return (int)($builder->get()->getRow()->_cnt ?? 0);
    }

    public function getDetails(int $idHeader): array
    {
        return $this->db->query("
            SELECT d.*, b.kode_barang, b.nama_barang,
                   COALESCE(rg.nama_gudang, '-') AS nama_gudang,
                   COALESCE(rp.pack_name, CAST(d.pack_id AS TEXT)) AS pack_name,
                   COALESCE(rs.nama_satuan, 'KG') AS nama_satuan
            FROM trans_purchase_return_detail d
            INNER JOIN ref_barang b ON b.id = d.id_barang
            LEFT JOIN ref_gudang rg ON rg.id = d.id_gudang
            LEFT JOIN ref_pack rp ON rp.id = d.pack_id
            LEFT JOIN ref_satuan rs ON rs.id = b.id_satuan
            WHERE d.id_header = ? AND d.active = 1
            ORDER BY d.id ASC
        ", [$idHeader])->getResult();
    }

    public function getApprovedReceives(string $search = ''): array
    {
        $sql = "
            SELECT rh.id, rh.rec_no, rh.rec_date, rh.id_po, po.po_no, po.id_vendor,
                   rv.nama AS nama_vendor, po.total AS po_total,
                   COALESCE(po.total_payment, 0) AS po_paid,
                   COALESCE(po.total_retur, 0) AS po_retur
            FROM trans_receive_header rh
            INNER JOIN trans_po_header po ON po.id = rh.id_po
            INNER JOIN ref_vendor rv ON rv.id = po.id_vendor
            WHERE rh.active = 1 AND rh.status = 1 AND rh.deleted_at IS NULL
        ";
        $params = [];
        if ($search !== '') {
            $sql .= " AND (LOWER(rh.rec_no) LIKE ? OR LOWER(po.po_no) LIKE ? OR LOWER(rv.nama) LIKE ?) ";
            $like = '%' . strtolower($search) . '%';
            $params = [$like, $like, $like];
        }
        $sql .= " ORDER BY rh.id DESC LIMIT 50";
        return $this->db->query($sql, $params)->getResult();
    }

    public function getReceiveItemsAvailable(int $idReceive, ?int $excludeReturnId = null): array
    {
        $sql = "
            SELECT rd.id AS id_receive_detail, rd.id_barang, rd.id_gudang,
                   COALESCE(NULLIF(TRIM(rd.lot_no), ''), '-') AS lot_no,
                   COALESCE(rd.pack_id, 1) AS pack_id,
                   rd.qty AS qty_receive,
                   COALESCE(rd.price, 0) AS price,
                   b.kode_barang, b.nama_barang,
                   COALESCE(rg.nama_gudang, '-') AS nama_gudang,
                   COALESCE(rp.pack_name, CAST(COALESCE(rd.pack_id, 1) AS TEXT)) AS pack_name,
                   COALESCE(rs.nama_satuan, 'KG') AS nama_satuan,
                   COALESCE((
                       SELECT SUM(prd.qty_retur)
                       FROM trans_purchase_return_detail prd
                       INNER JOIN trans_purchase_return_header prh ON prh.id = prd.id_header
                       WHERE prd.id_receive_detail = rd.id
                         AND prd.active = 1
                         AND prh.active = 1
                         AND prh.status = 1
                         " . ($excludeReturnId ? " AND prh.id <> " . (int)$excludeReturnId : "") . "
                   ), 0) AS qty_sudah_retur
            FROM trans_receive_detail rd
            INNER JOIN ref_barang b ON b.id = rd.id_barang
            LEFT JOIN ref_gudang rg ON rg.id = rd.id_gudang
            LEFT JOIN ref_pack rp ON rp.id = rd.pack_id
            LEFT JOIN ref_satuan rs ON rs.id = b.id_satuan
            WHERE rd.id_header = ? AND rd.active = 1 AND rd.deleted_at IS NULL
            ORDER BY rd.id ASC
        ";
        $rows = $this->db->query($sql, [$idReceive])->getResult();
        foreach ($rows as &$r) {
            $r->qty_sisa_retur = max(0, round((float)$r->qty_receive - (float)$r->qty_sudah_retur, 2));
        }
        return $rows;
    }

    public function saveDraft(int $id, array $headerData, array $items, int $userId): array
    {
        $now = date('Y-m-d H:i:s');
        $this->db->transStart();

        $totalRetur = 0;
        foreach ($items as $it) {
            $q = round((float)($it['qty_retur'] ?? 0), 2);
            $p = round((float)($it['price'] ?? 0), 2);
            if ($q > 0) {
                $totalRetur += round($q * $p, 2);
            }
        }
        if ($totalRetur <= 0) {
            $this->db->transRollback();
            throw new \Exception('Minimal 1 barang harus diisi Qty Retur lebih dari 0.');
        }

        if ($id > 0) {
            $hdr = $this->getData($id);
            if (!$hdr || (int)$hdr->active !== 1 || (int)$hdr->status !== 0) {
                $this->db->transRollback();
                throw new \Exception('Dokumen sudah Approved atau tidak ditemukan.');
            }
            $kode = $hdr->kode_retur;
            $this->db->table($this->table)->where('id', $id)->update([
                'tanggal' => $headerData['tanggal'],
                'keterangan' => $headerData['keterangan'] ?? null,
                'total_retur' => $totalRetur,
                'updated_by' => $userId,
                'updated_at' => $now,
            ]);
            $this->db->table($this->table2)->where('id_header', $id)->delete();
        } else {
            $kode = $this->generateKode();
            $this->db->table($this->table)->insert([
                'kode_retur' => $kode,
                'tanggal' => $headerData['tanggal'],
                'id_receive' => (int)$headerData['id_receive'],
                'id_po' => (int)$headerData['id_po'],
                'id_vendor' => (int)$headerData['id_vendor'],
                'total_retur' => $totalRetur,
                'kredit_tersedia' => 0,
                'kredit_terpakai' => 0,
                'keterangan' => $headerData['keterangan'] ?? null,
                'status' => 0,
                'active' => 1,
                'created_by' => $userId,
                'created_at' => $now,
            ]);
            $id = (int)$this->db->insertID();
        }

        foreach ($items as $it) {
            $qtyRetur = round((float)($it['qty_retur'] ?? 0), 2);
            if ($qtyRetur <= 0) continue;

            $qtyRec = round((float)($it['qty_receive'] ?? 0), 2);
            $price  = round((float)($it['price'] ?? 0), 2);
            $lotNo  = trim((string)($it['lot_no'] ?? '-'));
            if ($lotNo === '') $lotNo = '-';

            $this->db->table($this->table2)->insert([
                'id_header' => $id,
                'id_receive_detail' => (int)$it['id_receive_detail'],
                'id_barang' => (int)$it['id_barang'],
                'id_gudang' => (int)$it['id_gudang'],
                'lot_no' => $lotNo,
                'pack_id' => !empty($it['pack_id']) ? (int)$it['pack_id'] : 1,
                'qty_receive' => $qtyRec,
                'qty_retur' => $qtyRetur,
                'price' => $price,
                'subtotal' => round($qtyRetur * $price, 2),
                'keterangan' => trim((string)($it['keterangan'] ?? '')) ?: null,
                'active' => 1,
                'created_at' => $now,
            ]);
        }

        $this->db->transComplete();
        if ($this->db->transStatus() === false) {
            throw new \Exception('Gagal menyimpan draft Retur Pembelian.');
        }

        return ['id' => $id, 'kode_retur' => $kode];
    }

    public function approveReturn(int $idHeader, int $userId): array
    {
        $now = date('Y-m-d H:i:s');
        $this->db->transStart();

        $hdr = $this->getData($idHeader);
        if (!$hdr || (int)$hdr->active !== 1) {
            $this->db->transRollback();
            throw new \Exception('Dokumen Retur Pembelian tidak ditemukan.');
        }
        if ((int)$hdr->status !== 0) {
            $this->db->transRollback();
            throw new \Exception('Dokumen ini sudah Approved.');
        }

        $details = $this->getDetails($idHeader);
        if (empty($details)) {
            $this->db->transRollback();
            throw new \Exception('Detail item retur kosong.');
        }

        $availRows = $this->getReceiveItemsAvailable((int)$hdr->id_receive, $idHeader);
        $availMap = [];
        foreach ($availRows as $ar) {
            $availMap[(int)$ar->id_receive_detail] = (float)$ar->qty_sisa_retur;
        }

        $syncTargets = [];
        foreach ($details as $d) {
            $qtyRetur = round((float)$d->qty_retur, 2);
            if ($qtyRetur <= 0) continue;

            $maxSisa = $availMap[(int)$d->id_receive_detail] ?? 0;
            if ($qtyRetur > ($maxSisa + 0.001)) {
                $this->db->transRollback();
                throw new \Exception("Qty retur {$d->kode_barang} ({$qtyRetur}) melebihi sisa qty Receive yang belum diretur ({$maxSisa}).");
            }

            $lotNo  = trim((string)($d->lot_no ?? '-'));
            if ($lotNo === '') $lotNo = '-';
            $packId = !empty($d->pack_id) ? (int)$d->pack_id : 1;

            // Kurangi stok di trans_lots
            $lotRow = $this->db->table('trans_lots')
                ->where('id_barang', (int)$d->id_barang)
                ->where('id_gudang', (int)$d->id_gudang)
                ->where('lot_no', $lotNo)
                ->where('pack_id', $packId)
                ->where('COALESCE(active, 1) =', 1)
                ->get()->getRow();

            if ($lotRow) {
                $lotId = (int)$lotRow->id;
                $newQty = round((float)$lotRow->qty - $qtyRetur, 2);
                $this->db->table('trans_lots')->where('id', $lotId)->update([
                    'qty' => $newQty,
                    'updated_at' => $now,
                ]);
            } else {
                $this->db->table('trans_lots')->insert([
                    'id_barang' => (int)$d->id_barang,
                    'id_gudang' => (int)$d->id_gudang,
                    'lot_no' => $lotNo,
                    'pack_id' => $packId,
                    'qty' => -$qtyRetur,
                    'active' => 1,
                    'created_at' => $now,
                ]);
                $lotId = (int)$this->db->insertID();
            }

            // Catat mutasi keluar di trans_barang (RPO)
            $ketLine = trim((string)($d->keterangan ?? ''));
            if ($ketLine === '') {
                $ketLine = trim((string)($hdr->keterangan ?? 'Retur Pembelian'));
            }
            $this->db->table('trans_barang')->insert([
                'id_barang' => (int)$d->id_barang,
                'jenis_transaksi' => 2,
                'jumlah' => $qtyRetur,
                'id_gudang_asal' => (int)$d->id_gudang,
                'id_gudang_tujuan' => null,
                'keterangan' => $ketLine,
                'created_by' => $userId,
                'created_at' => $now,
                'active' => 1,
                'kode_transaksi' => $hdr->kode_retur,
                'lot_id' => $lotId,
                'tanggal' => $hdr->tanggal,
                'price' => (float)$d->price,
                'lot_no' => $lotNo,
                'pack_id' => $packId,
            ]);

            $syncTargets[] = [
                (int)$d->id_barang,
                $lotNo,
                (int)$d->id_gudang,
                (int)date('Y', strtotime($hdr->tanggal)),
                (int)date('n', strtotime($hdr->tanggal)),
                $packId,
            ];
        }

        // Hitung dampak ke PO & Kredit Retur:
        // Jika PO masih ada sisa hutang (total - total_payment - total_retur), retur memotong sisa hutang PO tsb.
        // Kelebihannya (jika PO sudah dibayar lunas / sebagian) menjadi kredit_tersedia utk dialokasikan ke PO selanjutnya.
        $po = $this->db->table('trans_po_header')->where('id', (int)$hdr->id_po)->get()->getRow();
        $totalRetur = round((float)$hdr->total_retur, 2);
        $poTotal = (float)($po->total ?? 0);
        $poPaid  = (float)($po->total_payment ?? 0);
        $poReturExisting = (float)($po->total_retur ?? 0);
        $sisaHutangPo = max(0, round($poTotal - $poPaid - $poReturExisting, 2));

        $potongPoIni = min($totalRetur, $sisaHutangPo);
        $kreditLebih = max(0, round($totalRetur - $potongPoIni, 2));

        if ($po) {
            $newPoRetur = round($poReturExisting + $potongPoIni, 2);
            $poUpdate = ['total_retur' => $newPoRetur];
            if (($poPaid + $newPoRetur) >= $poTotal) {
                $poUpdate['status'] = 2; // Lunas / Selesai
            }
            $this->db->table('trans_po_header')->where('id', (int)$hdr->id_po)->update($poUpdate);
        }

        $this->db->table($this->table)->where('id', $idHeader)->update([
            'status' => 1,
            'kredit_tersedia' => $kreditLebih,
            'kredit_terpakai' => 0,
            'approved_by' => $userId,
            'approved_at' => $now,
            'updated_by' => $userId,
            'updated_at' => $now,
        ]);

        $this->db->transComplete();
        if ($this->db->transStatus() === false) {
            throw new \Exception('Gagal approve Retur Pembelian.');
        }

        if (!empty($syncTargets)) {
            $mPersediaan = new LaporanPersediaanModel();
            foreach ($syncTargets as $st) {
                $mPersediaan->syncSingleLotHistory($st[0], $st[1], $st[2], $st[3], $st[4], $st[5]);
            }
        }

        return [
            'kode_retur' => $hdr->kode_retur,
            'potong_po' => $potongPoIni,
            'kredit_tersedia' => $kreditLebih,
        ];
    }

    public function getAvailableCreditsByVendor(int $idVendor): array
    {
        return $this->db->query("
            SELECT h.id, h.kode_retur, h.tanggal, po.po_no,
                   h.total_retur, h.kredit_tersedia, h.kredit_terpakai,
                   (h.kredit_tersedia - h.kredit_terpakai) AS sisa_kredit
            FROM trans_purchase_return_header h
            LEFT JOIN trans_po_header po ON po.id = h.id_po
            WHERE h.id_vendor = ?
              AND h.active = 1
              AND h.status = 1
              AND (h.kredit_tersedia - h.kredit_terpakai) > 0.001
            ORDER BY h.tanggal ASC, h.id ASC
        ", [$idVendor])->getResult();
    }
}
