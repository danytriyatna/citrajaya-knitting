<?php

namespace Modules\Keuangan\Models;

use CodeIgniter\Model;

class Mpajak extends Model
{
    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    public function getPerusahaanList()
    {
        return $this->db->table('ref_perusahaan')
            ->select('id, nama_perusahaan, nama_resmi, npwp, alamat, is_pkp, ppn_tarif, skema_pph, pph_tarif, catatan_pajak')
            ->where('active', 1)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResult();
    }

    public function getPerusahaanById($id)
    {
        return $this->db->table('ref_perusahaan')
            ->select('id, nama_perusahaan, nama_resmi, npwp, alamat, is_pkp, ppn_tarif, skema_pph, pph_tarif, catatan_pajak')
            ->where('id', (int)$id)
            ->get()
            ->getRow();
    }

    public function saveSettingPerusahaan($id, array $data)
    {
        return $this->db->table('ref_perusahaan')
            ->where('id', (int)$id)
            ->update($data);
    }

    public function getLaporanPajakData($idPerusahaan, $tahun, $bulan = null)
    {
        $company = $this->getPerusahaanById($idPerusahaan);
        if (!$company) {
            return null;
        }

        $isPkp = ((int)($company->is_pkp ?? 0) === 1);
        $ppnTarif = (float)($company->ppn_tarif ?? 11.00);

        $tahunInt = (int)$tahun;
        $bulanInt = ($bulan !== null && $bulan !== '' && $bulan !== 'all') ? (int)$bulan : null;

        $startDate = $bulanInt !== null
            ? sprintf('%04d-%02d-01', $tahunInt, $bulanInt)
            : sprintf('%04d-01-01', $tahunInt);
        $endDate = $bulanInt !== null
            ? date('Y-m-t', strtotime($startDate))
            : sprintf('%04d-12-31', $tahunInt);

        $yearStart = sprintf('%04d-01-01', $tahunInt);
        $yearEnd = sprintf('%04d-12-31', $tahunInt);

        // Tentukan skema PPh OTOMATIS berdasarkan total omzet fiskal (Sales Invoice Approved) 1 tahun penuh:
        // - Omzet Tahunan <= 4,8M -> PPH_FINAL_05 (PPh Final UMKM 0,5%)
        // - Omzet Tahunan >  4,8M -> PPH_BADAN (PPh Badan Pasal 31E: 11% + 22%)
        $rowOmzetTh = $this->db->table('trans_invoice ti')
            ->select('COALESCE(SUM(CASE WHEN COALESCE(ti.total, 0) > 0 THEN ti.total ELSE COALESCE(ti.grand_total, 0) END), 0) AS omzet_th', false)
            ->where('ti.active', 1)
            ->where('ti.status', 1)
            ->where('EXTRACT(YEAR FROM ti.tgl_transaksi) =', $tahunInt)
            ->where('COALESCE(ti.id_perusahaan, 1) =', (int)$idPerusahaan)
            ->get()->getRow();
        $omzetTahunan = (float)($rowOmzetTh->omzet_th ?? 0);
        $skemaPph = ($omzetTahunan <= 4800000000.0) ? 'PPH_FINAL_05' : 'PPH_BADAN';
        $pphTarif = ($skemaPph === 'PPH_FINAL_05') ? 0.50 : 22.00;

        // Ambil Sales Invoice Approved (basis pengakuan omzet fiskal / accrual sesuai UU KUP & PSAK)
        $builderInv = $this->db->table('trans_invoice ti');
        $builderInv->select("
            ti.id,
            ti.kode_invoice,
            ti.tgl_transaksi,
            COALESCE(rk.nama, '-') AS nama_buyer,
            COALESCE(NULLIF(TRIM(rk.npwp), ''), '-') AS npwp_buyer,
            COALESCE(ti.total, 0) AS dpp,
            COALESCE(ti.pph_total, 0) AS ppn_tercatat,
            COALESCE(ti.grand_total, 0) AS grand_total
        ", false);
        $builderInv->join('ref_konsumen rk', 'rk.id = ti.id_konsumen', 'left');
        $builderInv->where('ti.active', 1);
        $builderInv->where('ti.status', 1);
        $builderInv->where('EXTRACT(YEAR FROM ti.tgl_transaksi) =', $tahunInt);
        if ($bulanInt !== null) {
            $builderInv->where('EXTRACT(MONTH FROM ti.tgl_transaksi) =', $bulanInt);
        }
        $builderInv->where('COALESCE(ti.id_perusahaan, 1) =', (int)$idPerusahaan);
        $builderInv->orderBy('ti.tgl_transaksi', 'ASC');
        $builderInv->orderBy('ti.id', 'ASC');

        $rows = $builderInv->get()->getResult();

        $totalOmzet = 0.0;
        $totalPpnKeluaran = 0.0;
        $totalPphEstimasi = 0.0;

        foreach ($rows as &$r) {
            $dpp = (float)$r->dpp;
            $ppnTercatat = (float)$r->ppn_tercatat;
            $grandTotal = (float)$r->grand_total;

            if ($dpp <= 0 && $grandTotal > 0) {
                $dpp = $grandTotal;
                $r->dpp = $dpp;
            }

            $r->ppn_estimasi = 0.0;
            if ($isPkp) {
                $r->ppn_estimasi = $ppnTercatat > 0 ? $ppnTercatat : round($dpp * ($ppnTarif / 100), 2);
            }
            $r->pph_estimasi = ($skemaPph === 'PPH_FINAL_05') ? round($dpp * ($pphTarif / 100), 2) : 0.0;

            $totalOmzet += $dpp;
            $totalPpnKeluaran += $r->ppn_estimasi;
            $totalPphEstimasi += $r->pph_estimasi;
        }
        unset($r);

        // Hitung pembanding Cash-In (DP SO + Customer Receipt) agar transparan terhadap Menu Laba Rugi
        $cashInLabaRugi = 0.0;
        if ((int)$idPerusahaan === 1) {
            $rowCashDp = $this->db->query("
                SELECT COALESCE(SUM(dp.nominal), 0) AS total_dp
                FROM trans_sales_order_dp dp
                INNER JOIN trans_sales_order tso ON tso.id = dp.id_sales_order
                WHERE tso.active = 1 AND dp.active = 1 AND dp.nominal > 0
                  AND dp.tgl_dp >= ? AND dp.tgl_dp <= ?
            ", [$startDate, $endDate])->getRow();
            $rowCashCr = $this->db->query("
                SELECT COALESCE(SUM(tcr.total_bayar), 0) AS total_cr
                FROM trans_customer_receipt tcr
                WHERE tcr.active = 1 AND tcr.total_bayar > 0
                  AND tcr.tgl_transaksi >= ? AND tcr.tgl_transaksi <= ?
            ", [$startDate, $endDate])->getRow();
            $cashInLabaRugi = (float)($rowCashDp->total_dp ?? 0) + (float)($rowCashCr->total_cr ?? 0);
        }
        $selisihCashIn = $cashInLabaRugi - $totalOmzet;

        // Hitung komponen Biaya Produksi (identik dgn Rpt_laba_rugi: < 2026-08-01 dr PO Pembayaran, >= 2026-08-01 dr BTK Approved),
        // Beban Operasional (trans_akun_det), Laba Bersih, dan Simulasi Pasal 31E.
        $startDate = $bulanInt !== null
            ? sprintf('%04d-%02d-01', $tahunInt, $bulanInt)
            : sprintf('%04d-01-01', $tahunInt);
        $endDate = $bulanInt !== null
            ? date('Y-m-t', strtotime($startDate))
            : sprintf('%04d-12-31', $tahunInt);

        $cutoff = '2026-08-01';
        $totalBiayaProduksi = 0.0;

        if ((int)$idPerusahaan === 1) {
            if ($startDate < $cutoff) {
            $poEnd = min($endDate, '2026-07-31');
            $rowPoPay = $this->db->table('trans_po_pembayaran tpp')
                ->select('COALESCE(SUM(tpp.total_bayar), 0) AS total_bayar', false)
                ->where('tpp.active', 1)
                ->where('tpp.pay_date >=', $startDate)
                ->where('tpp.pay_date <=', $poEnd)
                ->get()->getRow();
            $totalBiayaProduksi += (float)($rowPoPay->total_bayar ?? 0);
        }

        if ($endDate >= $cutoff) {
            $btkStart = max($startDate, $cutoff);
            $rowBtk = $this->db->query("
                SELECT COALESCE(SUM(tbd.qty * COALESCE(NULLIF(tbd.price, 0), rb.harga_satuan, 0)), 0) AS total_btk
                FROM trans_barang_detail tbd
                JOIN trans_barang_header tbh ON tbh.id = CAST(tbd.id_header AS INTEGER)
                LEFT JOIN ref_barang rb ON rb.id = tbd.id_barang
                WHERE tbh.jenis_transaksi = 2
                  AND tbh.id_kategori IN (5, 16)
                  AND tbh.status = 1
                  AND tbh.active = 1
                  AND tbh.tanggal >= ?
                  AND tbh.tanggal <= ?
            ", [$btkStart, $endDate])->getRow();
            $totalBiayaProduksi += (float)($rowBtk->total_btk ?? 0);
            }
        }
        $totalPembelian = $totalBiayaProduksi;

        $totalBebanKeuangan = 0.0;
        if ((int)$idPerusahaan === 1) {
            $builderBeban = $this->db->table('trans_akun_det ai');
            $builderBeban->select('COALESCE(SUM(ai.jumlah), 0) AS total_beban', false);
            $builderBeban->join('m_coa mc', 'ai.coa_id = mc.id', 'inner');
            $builderBeban->join('trans_akun ay', 'ai.trans_akun_id = ay.id', 'inner');
            $builderBeban->where('ay.active', 1);
            $builderBeban->where('ay.trans_akun_date >=', $startDate);
            $builderBeban->where('ay.trans_akun_date <=', $endDate);
            $builderBeban->where('(CAST(mc.kode AS INTEGER) >= 5000 AND MOD(CAST(mc.kode AS INTEGER), 1000) != 0)');
            $rowBeban = $builderBeban->get()->getRow();
            $totalBebanKeuangan = (float)($rowBeban->total_beban ?? 0);
        }

        $labaBersih = $totalOmzet - $totalPembelian - $totalBebanKeuangan;
        $labaKenaPajak = max(0.0, $labaBersih);

        $batasFasilitas = 4800000000.0;
        $batasMax31E = 50000000000.0;
        $tarifNormal = ($skemaPph === 'PPH_BADAN' && $pphTarif > 0) ? ($pphTarif / 100.0) : 0.22;
        $tarifDiskon = $tarifNormal * 0.5;

        if ($labaKenaPajak <= 0 || $totalOmzet <= 0) {
            $labaFasilitas = 0.0;
            $labaNonFasilitas = 0.0;
        } elseif ($totalOmzet <= $batasFasilitas) {
            $labaFasilitas = $labaKenaPajak;
            $labaNonFasilitas = 0.0;
        } elseif ($totalOmzet <= $batasMax31E) {
            $labaFasilitas = round($labaKenaPajak * ($batasFasilitas / $totalOmzet), 2);
            $labaNonFasilitas = max(0.0, round($labaKenaPajak - $labaFasilitas, 2));
        } else {
            $labaFasilitas = 0.0;
            $labaNonFasilitas = $labaKenaPajak;
        }

        $pajakFasilitas = round($labaFasilitas * $tarifDiskon, 2);
        $pajakNonFasilitas = round($labaNonFasilitas * $tarifNormal, 2);
        $pajakBadanTotal = round($pajakFasilitas + $pajakNonFasilitas, 2);

        if ($skemaPph === 'PPH_BADAN') {
            $totalPphEstimasi = $pajakBadanTotal;
        }

        $pphBadanDetail = [
            'total_pembelian' => round($totalPembelian, 2),
            'total_beban' => round($totalBebanKeuangan, 2),
            'laba_bersih' => round($labaBersih, 2),
            'cash_in_laba_rugi' => round($cashInLabaRugi, 2),
            'selisih_cash_in' => round($selisihCashIn, 2),
            'laba_fasilitas_11' => $labaFasilitas,
            'pajak_fasilitas_11' => $pajakFasilitas,
            'laba_non_fasilitas_22' => $labaNonFasilitas,
            'pajak_non_fasilitas_22' => $pajakNonFasilitas,
            'total_pajak_badan' => $pajakBadanTotal,
            'angsuran_pph25_bulanan' => round($pajakBadanTotal / 12, 2),
        ];

        return [
            'company' => $company,
            'setting' => [
                'is_pkp' => $isPkp,
                'status_pkp_label' => $isPkp ? 'PKP' : 'Non-PKP',
                'ppn_tarif' => $ppnTarif,
                'skema_pph' => $skemaPph,
                'pph_tarif' => $pphTarif,
            ],
            'summary' => [
                'jumlah_invoice' => count($rows),
                'total_omzet' => round($totalOmzet, 2),
                'total_ppn_keluaran' => round($totalPpnKeluaran, 2),
                'total_pembelian' => round($totalPembelian, 2),
                'total_beban' => round($totalBebanKeuangan, 2),
                'laba_bersih' => round($labaBersih, 2),
                'total_pph_estimasi' => round($totalPphEstimasi, 2),
            ],
            'pph_badan_detail' => $pphBadanDetail,
            'rows' => $rows,
        ];
    }

    public function getSelisihDetail(int $idPerusahaan, int $tahun, $bulan = 'all'): array
    {
        $tahunInt = (int)$tahun;
        $bulanInt = ($bulan !== null && $bulan !== '' && $bulan !== 'all') ? (int)$bulan : null;

        $startDate = $bulanInt !== null
            ? sprintf('%04d-%02d-01', $tahunInt, $bulanInt)
            : sprintf('%04d-01-01', $tahunInt);
        $endDate = $bulanInt !== null
            ? date('Y-m-t', strtotime($startDate))
            : sprintf('%04d-12-31', $tahunInt);

        $soMap = [];
        $ensureSo = function (string $key, string $kodeSo, string $buyer, float $nilaiSo = 0.0) use (&$soMap) {
            if (!isset($soMap[$key])) {
                $soMap[$key] = [
                    'kode_so' => $kodeSo,
                    'buyer' => $buyer,
                    'nilai_so' => $nilaiSo,
                    'dp_sebelumnya' => 0.0,
                    'cr_sebelumnya' => 0.0,
                    'dp_periode' => 0.0,
                    'cr_periode' => 0.0,
                    'cash_in' => 0.0,
                    'omzet_invoice' => 0.0,
                    'selisih' => 0.0,
                    'selisih_akumulasi' => 0.0,
                    'invoices' => [],
                    'notes' => [],
                ];
            }
        };

        // 1. Invoice Approved periode ini -> alokasikan omzet ke masing-masing SO (id_ref)
        $invRows = $this->db->query("
            SELECT ti.id, ti.kode_invoice, ti.tgl_transaksi,
                   COALESCE(rk.nama, '-') AS buyer,
                   (CASE WHEN COALESCE(ti.total, 0) > 0 THEN ti.total ELSE COALESCE(ti.grand_total, 0) END) AS omzet
            FROM trans_invoice ti
            LEFT JOIN ref_konsumen rk ON rk.id = ti.id_konsumen
            WHERE ti.active = 1 AND ti.status = 1
              AND ti.tgl_transaksi >= ? AND ti.tgl_transaksi <= ?
              AND COALESCE(ti.id_perusahaan, 1) = ?
            ORDER BY ti.tgl_transaksi ASC, ti.id ASC
        ", [$startDate, $endDate, $idPerusahaan])->getResult();

        $invIds = array_map(fn($r) => (int)$r->id, $invRows);
        $invDetailMap = [];
        if (!empty($invIds)) {
            $idList = implode(',', $invIds);
            $detRows = $this->db->query("
                SELECT tid.id_invoice, tid.id_ref, tid.tipe_id,
                       COALESCE(NULLIF(tid.total, 0), tid.grand_total, 0) AS det_net,
                       COALESCE(tid.down_payment, 0) AS det_dp,
                       tso.kode_sales_order,
                       COALESCE(rk.nama, '-') AS so_buyer,
                       COALESCE((SELECT SUM(qty * harga_satuan) FROM trans_sales_order_ukuran WHERE id_sales_order = tso.id), 0) + COALESCE(tso.pengiriman, 0) AS nilai_so
                FROM trans_invoice_detail tid
                LEFT JOIN trans_sales_order tso ON tso.id = tid.id_ref AND tid.tipe_id = 2
                LEFT JOIN ref_konsumen rk ON rk.id = tso.id_konsumen
                WHERE tid.id_invoice IN ({$idList})
            ")->getResult();
            foreach ($detRows as $dr) {
                $invDetailMap[(int)$dr->id_invoice][] = $dr;
            }
        }

        $omzetInvTotal = 0.0;
        foreach ($invRows as $ir) {
            $omz = (float)$ir->omzet;
            $omzetInvTotal += $omz;
            $dets = $invDetailMap[(int)$ir->id] ?? [];
            if (empty($dets)) {
                $key = 'INV_' . $ir->id;
                $ensureSo($key, $ir->kode_invoice . ' (Non-SO)', $ir->buyer, 0.0);
                $soMap[$key]['omzet_invoice'] += $omz;
                $soMap[$key]['invoices'][$ir->kode_invoice] = $ir->kode_invoice;
            } else {
                $sumNet = array_sum(array_map(fn($d) => (float)$d->det_net, $dets));
                $sumBruto = array_sum(array_map(fn($d) => (float)$d->det_net + (float)$d->det_dp, $dets));
                $useBruto = (abs($sumBruto - $omz) < abs($sumNet - $omz));
                $sumDet = $useBruto ? $sumBruto : $sumNet;
                $allocated = 0.0;
                $lastIdx = count($dets) - 1;
                foreach ($dets as $idx => $d) {
                    $key = ((int)$d->tipe_id === 2 && !empty($d->kode_sales_order))
                        ? ('SO_' . (int)$d->id_ref)
                        : ('REF_' . (int)$d->tipe_id . '_' . (int)$d->id_ref);
                    $kode = ((int)$d->tipe_id === 2 && !empty($d->kode_sales_order))
                        ? $d->kode_sales_order
                        : ($ir->kode_invoice . ' (Sample/Ref)');
                    $buyer = !empty($d->so_buyer) && $d->so_buyer !== '-' ? $d->so_buyer : $ir->buyer;
                    $ensureSo($key, $kode, $buyer, (float)($d->nilai_so ?? 0));

                    $weight = $useBruto ? ((float)$d->det_net + (float)$d->det_dp) : (float)$d->det_net;
                    if ($idx === $lastIdx) {
                        $portion = round($omz - $allocated, 2);
                    } else {
                        $portion = ($sumDet > 0) ? round($omz * ($weight / $sumDet), 2) : ($idx === 0 ? $omz : 0.0);
                        $allocated += $portion;
                    }
                    $soMap[$key]['omzet_invoice'] += $portion;
                    $soMap[$key]['invoices'][$ir->kode_invoice] = $ir->kode_invoice;
                }
            }
        }

        $dpTotal = 0.0;
        $crTotal = 0.0;

        if ($idPerusahaan === 1) {
            // 2. DP SO periode ini per SO
            $dpRows = $this->db->query("
                SELECT tso.id AS id_so, tso.kode_sales_order,
                       COALESCE(rk.nama, '-') AS buyer,
                       COALESCE((SELECT SUM(qty * harga_satuan) FROM trans_sales_order_ukuran WHERE id_sales_order = tso.id), 0) + COALESCE(tso.pengiriman, 0) AS nilai_so,
                       SUM(dp.nominal) AS total_dp,
                       COALESCE((
                           SELECT STRING_AGG(DISTINCT ti.kode_invoice || CASE WHEN ti.status = 0 THEN ' (Draft)' ELSE '' END, ', ')
                           FROM trans_invoice_detail tid
                           INNER JOIN trans_invoice ti ON ti.id = tid.id_invoice
                           WHERE tid.id_ref = tso.id AND tid.tipe_id = 2 AND ti.active = 1
                       ), 'Belum ada invoice') AS status_inv
                FROM trans_sales_order_dp dp
                INNER JOIN trans_sales_order tso ON tso.id = dp.id_sales_order
                LEFT JOIN ref_konsumen rk ON rk.id = tso.id_konsumen
                WHERE tso.active = 1 AND dp.active = 1 AND dp.nominal > 0
                  AND dp.tgl_dp >= ? AND dp.tgl_dp <= ?
                GROUP BY tso.id, tso.kode_sales_order, rk.nama, tso.pengiriman
            ", [$startDate, $endDate])->getResult();

            foreach ($dpRows as $dr) {
                $dpAmt = (float)$dr->total_dp;
                $dpTotal += $dpAmt;
                $key = 'SO_' . (int)$dr->id_so;
                $ensureSo($key, $dr->kode_sales_order, $dr->buyer, (float)$dr->nilai_so);
                $soMap[$key]['dp_periode'] += $dpAmt;
                if (!empty($dr->status_inv) && $dr->status_inv !== 'Belum ada invoice') {
                    $soMap[$key]['notes'][$dr->status_inv] = $dr->status_inv;
                }
            }

            // 3. CR periode ini -> alokasikan ke masing-masing SO melalui invoice detail
            $crHeaderRow = $this->db->query("
                SELECT COALESCE(SUM(tcr.total_bayar), 0) AS total_cr
                FROM trans_customer_receipt tcr
                WHERE tcr.active = 1 AND tcr.total_bayar > 0
                  AND tcr.tgl_transaksi >= ? AND tcr.tgl_transaksi <= ?
            ", [$startDate, $endDate])->getRow();
            $crTotal = (float)($crHeaderRow->total_cr ?? 0);

            $crDetRows = $this->db->query("
                SELECT crd.id_invoice, SUM(crd.pay_item) AS bayar,
                       ti.kode_invoice, ti.tgl_transaksi AS tgl_inv, ti.status AS inv_status,
                       COALESCE(rk.nama, '-') AS buyer
                FROM trans_customer_receipt_detail crd
                INNER JOIN trans_customer_receipt tcr ON tcr.id = crd.id_cr
                INNER JOIN trans_invoice ti ON ti.id = crd.id_invoice
                LEFT JOIN ref_konsumen rk ON rk.id = tcr.id_konsumen
                WHERE tcr.active = 1 AND tcr.total_bayar > 0 AND crd.pay_item > 0
                  AND tcr.tgl_transaksi >= ? AND tcr.tgl_transaksi <= ?
                GROUP BY crd.id_invoice, ti.kode_invoice, ti.tgl_transaksi, ti.status, rk.nama
            ", [$startDate, $endDate])->getResult();

            $crInvIds = array_map(fn($r) => (int)$r->id_invoice, $crDetRows);
            $crInvDetMap = [];
            if (!empty($crInvIds)) {
                $crIdList = implode(',', $crInvIds);
                $detRows2 = $this->db->query("
                    SELECT tid.id_invoice, tid.id_ref, tid.tipe_id,
                           COALESCE(NULLIF(tid.total, 0), tid.grand_total, 0) AS det_amt,
                           tso.kode_sales_order,
                           COALESCE(rk.nama, '-') AS so_buyer,
                           COALESCE((SELECT SUM(qty * harga_satuan) FROM trans_sales_order_ukuran WHERE id_sales_order = tso.id), 0) + COALESCE(tso.pengiriman, 0) AS nilai_so
                    FROM trans_invoice_detail tid
                    LEFT JOIN trans_sales_order tso ON tso.id = tid.id_ref AND tid.tipe_id = 2
                    LEFT JOIN ref_konsumen rk ON rk.id = tso.id_konsumen
                    WHERE tid.id_invoice IN ({$crIdList})
                ")->getResult();
                foreach ($detRows2 as $dr) {
                    $crInvDetMap[(int)$dr->id_invoice][] = $dr;
                }
            }

            $crDetailAllocatedTotal = 0.0;
            foreach ($crDetRows as $cr) {
                $pay = (float)$cr->bayar;
                $crDetailAllocatedTotal += $pay;
                $dets = $crInvDetMap[(int)$cr->id_invoice] ?? [];
                $isInPeriodInv = ($cr->tgl_inv >= $startDate && $cr->tgl_inv <= $endDate && (int)$cr->inv_status === 1);
                $noteTag = $isInPeriodInv ? $cr->kode_invoice : ($cr->kode_invoice . ' (' . $cr->tgl_inv . ')');

                if (empty($dets)) {
                    $key = 'INV_' . (int)$cr->id_invoice;
                    $ensureSo($key, $cr->kode_invoice . ' (Non-SO)', $cr->buyer, 0.0);
                    $soMap[$key]['cr_periode'] += $pay;
                    $soMap[$key]['notes'][$noteTag] = $noteTag;
                } else {
                    $sumDet = array_sum(array_map(fn($d) => (float)$d->det_amt, $dets));
                    $allocated = 0.0;
                    $lastIdx = count($dets) - 1;
                    foreach ($dets as $idx => $d) {
                        $key = ((int)$d->tipe_id === 2 && !empty($d->kode_sales_order))
                            ? ('SO_' . (int)$d->id_ref)
                            : ('REF_' . (int)$d->tipe_id . '_' . (int)$d->id_ref);
                        $kode = ((int)$d->tipe_id === 2 && !empty($d->kode_sales_order))
                            ? $d->kode_sales_order
                            : ($cr->kode_invoice . ' (Sample/Ref)');
                        $buyer = !empty($d->so_buyer) && $d->so_buyer !== '-' ? $d->so_buyer : $cr->buyer;
                        $ensureSo($key, $kode, $buyer, (float)($d->nilai_so ?? 0));

                        if ($idx === $lastIdx) {
                            $portion = round($pay - $allocated, 2);
                        } else {
                            $portion = ($sumDet > 0) ? round($pay * ((float)$d->det_amt / $sumDet), 2) : ($idx === 0 ? $pay : 0.0);
                            $allocated += $portion;
                        }
                        $soMap[$key]['cr_periode'] += $portion;
                        $soMap[$key]['notes'][$noteTag] = $noteTag;
                    }
                }
            }

            $crHeaderDiff = round($crTotal - $crDetailAllocatedTotal, 2);
            if (abs($crHeaderDiff) > 0.01) {
                $ensureSo('CR_HEADER_DIFF', '(Selisih Header CR)', '-', 0.0);
                $soMap['CR_HEADER_DIFF']['cr_periode'] += $crHeaderDiff;
                $soMap['CR_HEADER_DIFF']['notes']['Selisih pembulatan/admin header CR'] = 'Selisih pembulatan/admin header CR';
            }
        }

        // 4. Ambil DP & CR tahun/periode sebelumnya (< startDate)
        if ($idPerusahaan === 1 && !empty($soMap)) {
            $soIdsAll = [];
            foreach (array_keys($soMap) as $k) {
                if (strpos($k, 'SO_') === 0) {
                    $soIdsAll[] = (int)substr($k, 3);
                }
            }
            if (!empty($soIdsAll)) {
                $soIdList = implode(',', array_unique($soIdsAll));
                $prevDpRows = $this->db->query("
                    SELECT dp.id_sales_order AS id_so, SUM(dp.nominal) AS total_dp_prev
                    FROM trans_sales_order_dp dp
                    WHERE dp.active = 1 AND dp.nominal > 0
                      AND dp.tgl_dp < ?
                      AND dp.id_sales_order IN ({$soIdList})
                    GROUP BY dp.id_sales_order
                ", [$startDate])->getResult();
                foreach ($prevDpRows as $pdr) {
                    $key = 'SO_' . (int)$pdr->id_so;
                    if (isset($soMap[$key])) {
                        $soMap[$key]['dp_sebelumnya'] = (float)$pdr->total_dp_prev;
                    }
                }
            }

            // CR dengan tanggal < startDate yang melunasi invoice periode ini (misal CR260100011 tgl 2025-12-31 utk SI260100013)
            if (!empty($invIds)) {
                $invIdList = implode(',', array_unique($invIds));
                $prevCrRows = $this->db->query("
                    SELECT crd.id_invoice, SUM(crd.pay_item) AS bayar_prev
                    FROM trans_customer_receipt_detail crd
                    INNER JOIN trans_customer_receipt tcr ON tcr.id = crd.id_cr
                    WHERE tcr.active = 1 AND tcr.total_bayar > 0 AND crd.pay_item > 0
                      AND tcr.tgl_transaksi < ?
                      AND crd.id_invoice IN ({$invIdList})
                    GROUP BY crd.id_invoice
                ", [$startDate])->getResult();

                foreach ($prevCrRows as $pcr) {
                    $payPrev = (float)$pcr->bayar_prev;
                    $dets = $invDetailMap[(int)$pcr->id_invoice] ?? [];
                    if (empty($dets)) {
                        $key = 'INV_' . (int)$pcr->id_invoice;
                        if (isset($soMap[$key])) {
                            $soMap[$key]['cr_sebelumnya'] += $payPrev;
                        }
                    } else {
                        $sumNet = array_sum(array_map(fn($d) => (float)$d->det_net, $dets));
                        $allocated = 0.0;
                        $lastIdx = count($dets) - 1;
                        foreach ($dets as $idx => $d) {
                            $key = ((int)$d->tipe_id === 2 && !empty($d->kode_sales_order))
                                ? ('SO_' . (int)$d->id_ref)
                                : ('REF_' . (int)$d->tipe_id . '_' . (int)$d->id_ref);
                            if ($idx === $lastIdx) {
                                $portion = round($payPrev - $allocated, 2);
                            } else {
                                $portion = ($sumNet > 0) ? round($payPrev * ((float)$d->det_net / $sumNet), 2) : ($idx === 0 ? $payPrev : 0.0);
                                $allocated += $portion;
                            }
                            if (isset($soMap[$key])) {
                                $soMap[$key]['cr_sebelumnya'] += $portion;
                            }
                        }
                    }
                }
            }
        }

        $rows = [];
        foreach ($soMap as $item) {
            $item['dp_sebelumnya'] = round($item['dp_sebelumnya'], 2);
            $item['cr_sebelumnya'] = round($item['cr_sebelumnya'], 2);
            $item['dp_periode'] = round($item['dp_periode'], 2);
            $item['cr_periode'] = round($item['cr_periode'], 2);
            $item['cash_in'] = round($item['dp_periode'] + $item['cr_periode'], 2);
            $item['omzet_invoice'] = round($item['omzet_invoice'], 2);
            $item['selisih'] = round($item['cash_in'] - $item['omzet_invoice'], 2);
            $item['selisih_akumulasi'] = round(($item['dp_sebelumnya'] + $item['cr_sebelumnya'] + $item['cash_in']) - $item['omzet_invoice'], 2);

            if (abs($item['selisih']) <= 0.01) {
                continue;
            }

            $ketParts = !empty($item['invoices'])
                ? array_values($item['invoices'])
                : (!empty($item['notes']) ? array_values($item['notes']) : ['Belum ada invoice']);
            $item['keterangan'] = implode(', ', $ketParts);
            unset($item['invoices'], $item['notes']);
            $rows[] = $item;
        }

        usort($rows, fn($a, $b) => strcmp((string)$a['kode_so'], (string)$b['kode_so']));

        $cashIn = $dpTotal + $crTotal;
        $selisih = $cashIn - $omzetInvTotal;

        return [
            'summary' => [
                'omzet_invoice' => round($omzetInvTotal, 2),
                'dp_periode' => round($dpTotal, 2),
                'cr_periode' => round($crTotal, 2),
                'cash_in' => round($cashIn, 2),
                'selisih' => round($selisih, 2),
                'jumlah_so_selisih' => count($rows),
            ],
            'rows' => $rows,
        ];
    }
}
