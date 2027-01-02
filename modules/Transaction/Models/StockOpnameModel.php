<?php

namespace Modules\Transaction\Models;

use Modules\Laporan\Models\LaporanPersediaanModel;

class StockOpnameModel extends \App\Models\PrModel
{
    protected $table = "trans_stock_opname_header";
    protected $table2 = "trans_stock_opname_detail";
    protected $_data = null;
    protected $primaryKey = 'id';

    public function __construct()
    {
        parent::__construct();
    }

    public function generete_kode(): string
    {
        $prefix = "SOP" . date("ym");
        $row = $this->db->query("
            SELECT kode_opname
            FROM trans_stock_opname_header
            WHERE kode_opname LIKE ?
            ORDER BY id DESC
            LIMIT 1
        ", [$prefix . '%'])->getRow();

        $nextNum = 1;
        if (!empty($row->kode_opname)) {
            $suffix = (int)substr($row->kode_opname, strlen($prefix));
            $nextNum = $suffix + 1;
        }
        return $prefix . str_pad((string)$nextNum, 5, '0', STR_PAD_LEFT);
    }

    public function getData($id = null, $offset = null, $limit = null, $order = null, $filters = null, $params = null)
    {
        $builder = $this->db->table($this->table . " h");
        $builder->select("
            h.id, h.kode_opname, h.tanggal, h.bulan, h.tahun, h.id_gudang, h.id_jenis_barang,
            h.keterangan, h.status, h.active, h.created_at, h.approved_at,
            COALESCE(rg.nama_gudang, '-') AS nama_gudang,
            COALESCE(rjb.nama_jenis_barang, 'Semua Jenis Barang') AS nama_jenis_barang,
            COALESCE((
                SELECT COUNT(1)
                FROM trans_stock_opname_detail d
                WHERE d.id_header = h.id AND d.active = 1 AND ABS(d.selisih) > 0.001
            ), 0) AS jml_selisih
        ", false);
        $builder->join("ref_gudang rg", "rg.id = h.id_gudang", "left");
        $builder->join("ref_jenis_barang rjb", "rjb.id = h.id_jenis_barang", "left");

        if (empty($id)) {
            $builder->where("h.active", 1);
            $searchVal = (!empty($filters) && is_array($filters) && isset($filters[0]['value']))
                ? trim((string)$filters[0]['value'])
                : '';
            if ($searchVal !== '') {
                $builder->groupStart();
                $builder->where("LOWER(h.kode_opname) LIKE", strtolower("%{$searchVal}%"));
                $builder->orWhere("LOWER(COALESCE(rg.nama_gudang, '')) LIKE", strtolower("%{$searchVal}%"));
                $builder->orWhere("LOWER(COALESCE(h.keterangan, '')) LIKE", strtolower("%{$searchVal}%"));
                $builder->groupEnd();
            }
            if (!empty($order)) {
                $builder->orderBy($order[0]['field'], $order[0]['dir'], true);
            } else {
                $builder->orderBy("h.id", "DESC");
            }
            $offset = empty($offset) ? 0 : (int)$offset;
            $limit  = empty($limit) ? 25 : (int)$limit;
            $builder->limit($limit, $offset);
            return $builder->get()->getResult();
        }

        $builder->where("h.id", (int)$id);
        return $builder->get()->getRow();
    }

    public function getDataCnt($filters = null)
    {
        $builder = $this->db->table($this->table . " h");
        $builder->select("COUNT(1) AS _cnt", false);
        $builder->join("ref_gudang rg", "rg.id = h.id_gudang", "left");
        $builder->where("h.active", 1);
        $searchVal = (!empty($filters) && is_array($filters) && isset($filters[0]['value']))
            ? trim((string)$filters[0]['value'])
            : '';
        if ($searchVal !== '') {
            $builder->groupStart();
            $builder->where("LOWER(h.kode_opname) LIKE", strtolower("%{$searchVal}%"));
            $builder->orWhere("LOWER(COALESCE(rg.nama_gudang, '')) LIKE", strtolower("%{$searchVal}%"));
            $builder->orWhere("LOWER(COALESCE(h.keterangan, '')) LIKE", strtolower("%{$searchVal}%"));
            $builder->groupEnd();
        }
        return (int)($builder->get()->getRow()->_cnt ?? 0);
    }

    public function getSavedDetailsMap(int $idHeader): array
    {
        $rows = $this->db->table($this->table2 . " d")
            ->select("d.*, rb.kode_barang, rb.nama_barang, COALESCE(rp.pack_name, CAST(d.pack_id AS VARCHAR)) AS pack_name", false)
            ->join("ref_barang rb", "rb.id = d.id_barang", "left")
            ->join("ref_pack rp", "rp.id = d.pack_id", "left")
            ->where("d.id_header", $idHeader)
            ->where("d.active", 1)
            ->get()->getResult();

        $map = [];
        foreach ($rows as $r) {
            $lotClean = trim((string)($r->lot_no ?? ''));
            if ($lotClean === '') $lotClean = '-';
            $packId = !empty($r->pack_id) ? (int)$r->pack_id : 1;
            $key = "{$r->id_barang}|{$lotClean}|{$packId}";
            $map[$key] = $r;
        }
        return $map;
    }

    /**
     * Ambil daftar stok per Barang + Lot + Pack persis seperti Laporan Persediaan.
     * Jika $idHeader ada, gabungkan dengan data opname yang sudah tersimpan.
     */
    public function getOpnameItems(int $idGudang, ?int $idJenisBarang, int $tahun, int $bulan, ?int $idHeader = null): array
    {
        $mPersediaan = new LaporanPersediaanModel();
        $raw = $mPersediaan->getDataGudang($idJenisBarang ?: null, $idGudang ?: null, $tahun, $bulan, []);

        $grouped = [];
        foreach ($raw as $row) {
            $lotClean = trim((string)($row->lot_no ?? ''));
            if ($lotClean === '') $lotClean = '-';
            $packId = !empty($row->pack_id) ? (int)$row->pack_id : 1;
            $key = "{$row->id_barang}|{$lotClean}|{$packId}";

            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'id_barang' => (int)$row->id_barang,
                    'kode_barang' => $row->kode_barang ?? '',
                    'nama_barang' => $row->nama_barang ?? '',
                    'lot_no' => $lotClean,
                    'pack_id' => $packId,
                    'pack_name' => $row->pack_name ?? (string)$packId,
                    'qty_akhir' => (float)($row->saldo_akhir ?? 0),
                    'price' => (float)($row->price ?? 0),
                ];
            } else {
                $grouped[$key]['qty_akhir'] += (float)($row->saldo_akhir ?? 0);
            }
        }

        $savedMap = !empty($idHeader) ? $this->getSavedDetailsMap((int)$idHeader) : [];
        $header = !empty($idHeader) ? $this->getData((int)$idHeader) : null;
        $isApproved = ($header && (int)$header->status === 1);

        $result = [];
        foreach ($grouped as $key => $item) {
            $saved = $savedMap[$key] ?? null;
            if ($isApproved && !$saved) {
                continue;
            }
            $qtySistem = $saved ? (float)$saved->qty_sistem : round((float)$item['qty_akhir'], 2);
            $qtyFisik  = $saved ? (float)$saved->qty_fisik : $qtySistem;
            $selisih   = round($qtyFisik - $qtySistem, 2);

            $result[] = [
                'id_barang' => $item['id_barang'],
                'kode_barang' => $item['kode_barang'],
                'nama_barang' => $item['nama_barang'],
                'lot_no' => $item['lot_no'],
                'pack_id' => $item['pack_id'],
                'pack_name' => $item['pack_name'],
                'qty_akhir' => $qtySistem,
                'qty_fisik' => $qtyFisik,
                'selisih' => $selisih,
                'price' => $item['price'],
                'keterangan' => $saved ? (string)($saved->keterangan ?? '') : '',
                'is_saved' => $saved ? true : false,
            ];
            unset($savedMap[$key]);
        }

        // Jika ada item tersimpan yang tidak lagi muncul di $grouped (misal stok akhir = 0 tapi sudah diopname)
        foreach ($savedMap as $saved) {
            $qtySistem = (float)$saved->qty_sistem;
            $qtyFisik  = (float)$saved->qty_fisik;
            $result[] = [
                'id_barang' => (int)$saved->id_barang,
                'kode_barang' => $saved->kode_barang ?? '',
                'nama_barang' => $saved->nama_barang ?? '',
                'lot_no' => trim((string)($saved->lot_no ?? '-')) ?: '-',
                'pack_id' => !empty($saved->pack_id) ? (int)$saved->pack_id : 1,
                'pack_name' => $saved->pack_name ?? (string)($saved->pack_id ?? 1),
                'qty_akhir' => $qtySistem,
                'qty_fisik' => $qtyFisik,
                'selisih' => round($qtyFisik - $qtySistem, 2),
                'price' => (float)($saved->price ?? 0),
                'keterangan' => (string)($saved->keterangan ?? ''),
                'is_saved' => true,
            ];
        }

        usort($result, function ($a, $b) {
            $c1 = strcmp($a['kode_barang'], $b['kode_barang']);
            if ($c1 !== 0) return $c1;
            $c2 = strcmp($a['lot_no'], $b['lot_no']);
            if ($c2 !== 0) return $c2;
            return $a['pack_id'] <=> $b['pack_id'];
        });

        return $result;
    }

    public function upsertDraftItem(array $headerInput, array $itemInput, int $userId): array
    {
        $now = date('Y-m-d H:i:s');
        $idHeader = !empty($headerInput['id_header']) ? (int)$headerInput['id_header'] : 0;

        $this->db->transStart();
        if ($idHeader <= 0) {
            $kode = $this->generete_kode();
            $this->db->table($this->table)->insert([
                'kode_opname' => $kode,
                'tanggal' => $headerInput['tanggal'],
                'bulan' => (int)$headerInput['bulan'],
                'tahun' => (int)$headerInput['tahun'],
                'id_gudang' => (int)$headerInput['id_gudang'],
                'id_jenis_barang' => !empty($headerInput['id_jenis_barang']) ? (int)$headerInput['id_jenis_barang'] : null,
                'keterangan' => $headerInput['keterangan'] ?? null,
                'status' => 0,
                'active' => 1,
                'created_by' => $userId,
                'created_at' => $now,
            ]);
            $idHeader = (int)$this->db->insertID();
        } else {
            $hdr = $this->getData($idHeader);
            if (!$hdr || (int)$hdr->status !== 0) {
                $this->db->transRollback();
                throw new \Exception('Dokumen Stock Opname sudah Approved atau tidak ditemukan.');
            }
            $kode = $hdr->kode_opname;
            $this->db->table($this->table)->where('id', $idHeader)->update([
                'tanggal' => $headerInput['tanggal'],
                'keterangan' => $headerInput['keterangan'] ?? $hdr->keterangan,
                'updated_by' => $userId,
                'updated_at' => $now,
            ]);
        }

        $idBarang = (int)$itemInput['id_barang'];
        $lotNo    = trim((string)($itemInput['lot_no'] ?? '-'));
        if ($lotNo === '') $lotNo = '-';
        $packId   = !empty($itemInput['pack_id']) ? (int)$itemInput['pack_id'] : 1;
        $qtySistem = round((float)$itemInput['qty_sistem'], 2);
        $qtyFisik  = round((float)$itemInput['qty_fisik'], 2);
        $selisih   = round($qtyFisik - $qtySistem, 2);
        $price     = round((float)($itemInput['price'] ?? 0), 2);
        $ketItem   = trim((string)($itemInput['keterangan'] ?? ''));

        $existing = $this->db->table($this->table2)
            ->where('id_header', $idHeader)
            ->where('id_barang', $idBarang)
            ->where('lot_no', $lotNo)
            ->where('pack_id', $packId)
            ->get()->getRow();

        if ($existing) {
            $this->db->table($this->table2)->where('id', $existing->id)->update([
                'qty_sistem' => $qtySistem,
                'qty_fisik' => $qtyFisik,
                'selisih' => $selisih,
                'price' => $price,
                'keterangan' => $ketItem !== '' ? $ketItem : null,
                'active' => 1,
                'updated_at' => $now,
            ]);
        } else {
            $this->db->table($this->table2)->insert([
                'id_header' => $idHeader,
                'id_barang' => $idBarang,
                'lot_no' => $lotNo,
                'pack_id' => $packId,
                'qty_sistem' => $qtySistem,
                'qty_fisik' => $qtyFisik,
                'selisih' => $selisih,
                'price' => $price,
                'keterangan' => $ketItem !== '' ? $ketItem : null,
                'active' => 1,
                'created_at' => $now,
            ]);
        }

        $this->db->transComplete();
        if ($this->db->transStatus() === false) {
            throw new \Exception('Gagal menyimpan item Stock Opname.');
        }

        return [
            'id_header' => $idHeader,
            'kode_opname' => $kode,
            'selisih' => $selisih,
        ];
    }

    public function approveOpname(int $idHeader, int $userId): array
    {
        $now = date('Y-m-d H:i:s');
        $this->db->transStart();

        $hdr = $this->getData($idHeader);
        if (!$hdr || (int)$hdr->active !== 1) {
            $this->db->transRollback();
            throw new \Exception('Dokumen Stock Opname tidak ditemukan.');
        }
        if ((int)$hdr->status !== 0) {
            $this->db->transRollback();
            throw new \Exception('Dokumen Stock Opname ini sudah Approved.');
        }

        $details = $this->db->table($this->table2)
            ->where('id_header', $idHeader)
            ->where('active', 1)
            ->get()->getResult();

        $postedCount = 0;
        $syncTargets = [];
        foreach ($details as $d) {
            $selisih = round((float)$d->selisih, 2);
            if (abs($selisih) <= 0.001) {
                continue;
            }

            $idBarang = (int)$d->id_barang;
            $idGudang = (int)$hdr->id_gudang;
            $lotNo    = trim((string)($d->lot_no ?? '-'));
            if ($lotNo === '') $lotNo = '-';
            $packId   = !empty($d->pack_id) ? (int)$d->pack_id : 1;

            // Update atau buat baris di trans_lots
            $lotRow = $this->db->table('trans_lots')
                ->where('id_barang', $idBarang)
                ->where('id_gudang', $idGudang)
                ->where('lot_no', $lotNo)
                ->where('pack_id', $packId)
                ->where('COALESCE(active, 1) =', 1)
                ->get()->getRow();

            if ($lotRow) {
                $lotId = (int)$lotRow->id;
                $newQty = round((float)$lotRow->qty + $selisih, 2);
                $this->db->table('trans_lots')->where('id', $lotId)->update([
                    'qty' => $newQty,
                    'updated_at' => $now,
                ]);
            } else {
                $this->db->table('trans_lots')->insert([
                    'id_barang' => $idBarang,
                    'id_gudang' => $idGudang,
                    'lot_no' => $lotNo,
                    'pack_id' => $packId,
                    'qty' => $selisih,
                    'active' => 1,
                    'created_at' => $now,
                ]);
                $lotId = (int)$this->db->insertID();
            }

            $isMasuk = ($selisih > 0);
            $ketLine = trim((string)($d->keterangan ?? ''));
            if ($ketLine === '') {
                $ketLine = trim((string)($hdr->keterangan ?? 'Penyesuaian Persediaan (Stock Opname)'));
            }

            $this->db->table('trans_barang')->insert([
                'id_barang' => $idBarang,
                'jenis_transaksi' => $isMasuk ? 1 : 2,
                'jumlah' => abs($selisih),
                'id_gudang_asal' => $isMasuk ? null : $idGudang,
                'id_gudang_tujuan' => $isMasuk ? $idGudang : null,
                'keterangan' => $ketLine,
                'created_by' => $userId,
                'created_at' => $now,
                'active' => 1,
                'kode_transaksi' => $hdr->kode_opname,
                'lot_id' => $lotId,
                'tanggal' => $hdr->tanggal,
                'price' => (float)($d->price ?? 0),
                'lot_no' => $lotNo,
                'pack_id' => $packId,
            ]);
            $syncTargets[] = [$idBarang, $lotNo, $idGudang, (int)$hdr->tahun, (int)$hdr->bulan, $packId];
            $postedCount++;
        }

        $this->db->table($this->table)->where('id', $idHeader)->update([
            'status' => 1,
            'approved_by' => $userId,
            'approved_at' => $now,
            'updated_by' => $userId,
            'updated_at' => $now,
        ]);

        $this->db->transComplete();
        if ($this->db->transStatus() === false) {
            throw new \Exception('Gagal memposting Stock Opname ke kartu stok.');
        }

        if (!empty($syncTargets)) {
            $mPersediaan = new LaporanPersediaanModel();
            foreach ($syncTargets as $st) {
                $mPersediaan->syncSingleLotHistory($st[0], $st[1], $st[2], $st[3], $st[4], $st[5]);
            }
        }

        return [
            'kode_opname' => $hdr->kode_opname,
            'posted_count' => $postedCount,
        ];
    }

    public function getPrintDetails(int $idHeader): array
    {
        return $this->db->query("
            SELECT d.id_barang, b.kode_barang, b.nama_barang,
                   COALESCE(NULLIF(TRIM(d.lot_no), ''), '-') AS lot_no,
                   d.pack_id, COALESCE(rp.pack_name, CAST(d.pack_id AS TEXT)) AS pack_name,
                   COALESCE(rs.nama_satuan, 'KG') AS nama_satuan,
                   d.qty_sistem, d.qty_fisik, d.selisih, d.keterangan
            FROM trans_stock_opname_detail d
            INNER JOIN ref_barang b ON b.id = d.id_barang
            LEFT JOIN ref_pack rp ON rp.id = d.pack_id
            LEFT JOIN ref_satuan rs ON rs.id = b.id_satuan
            WHERE d.id_header = ?
              AND d.active = 1
              AND ABS(d.selisih) > 0.001
            ORDER BY b.kode_barang ASC, d.lot_no ASC, d.pack_id ASC
        ", [$idHeader])->getResult();
    }
}
