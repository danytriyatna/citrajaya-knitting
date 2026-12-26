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

        // Tentukan skema PPh OTOMATIS berdasarkan total uang masuk (Omzet Laba Rugi: DP SO + Customer Receipt) 1 tahun penuh:
        // - Omzet Tahunan <= 4,8M -> PPH_FINAL_05 (PPh Final UMKM 0,5%)
        // - Omzet Tahunan >  4,8M -> PPH_BADAN (PPh Badan Pasal 31E: 11% + 22%)
        $rowYearDp = $this->db->query("
            SELECT COALESCE(SUM(dp.nominal), 0) AS total_dp
            FROM trans_sales_order_dp dp
            INNER JOIN trans_sales_order tso ON tso.id = dp.id_sales_order
            WHERE tso.active = 1 AND dp.active = 1 AND dp.nominal > 0
              AND dp.tgl_dp >= ? AND dp.tgl_dp <= ?
        ", [$yearStart, $yearEnd])->getRow();

        $rowYearCr = $this->db->query("
            SELECT COALESCE(SUM(tcr.total_bayar), 0) AS total_cr
            FROM trans_customer_receipt tcr
            WHERE tcr.active = 1 AND tcr.total_bayar > 0
              AND tcr.tgl_transaksi >= ? AND tcr.tgl_transaksi <= ?
        ", [$yearStart, $yearEnd])->getRow();

        $omzetTahunan = (float)($rowYearDp->total_dp ?? 0) + (float)($rowYearCr->total_cr ?? 0);
        // Catatan: saat ini seluruh penerimaan SO & CR di Laba Rugi adalah milik P1 (id=1)
        if ((int)$idPerusahaan !== 1) {
            $omzetTahunan = 0.0;
        }
        $skemaPph = ($omzetTahunan <= 4800000000.0) ? 'PPH_FINAL_05' : 'PPH_BADAN';
        $pphTarif = ($skemaPph === 'PPH_FINAL_05') ? 0.50 : 22.00;

        // Ambil rincian uang masuk periode terpilih (identik 1:1 dgn Rpt_laba_rugi: DP SO + Customer Receipt)
        $rows = [];
        if ((int)$idPerusahaan === 1) {
            $sqlUangMasuk = "
                SELECT
                    'DP Sales Order' AS jenis_trx,
                    dp.tgl_dp AS tgl_transaksi,
                    tso.kode_sales_order AS kode_transaksi,
                    COALESCE(rk.nama, '-') AS nama_buyer,
                    COALESCE(NULLIF(TRIM(rk.npwp), ''), '-') AS npwp_buyer,
                    COALESCE(CONCAT(rr.rekening_no, ' - ', rr.rekening_bank), '-') AS tipe_bayar,
                    dp.nominal AS nominal
                FROM trans_sales_order_dp dp
                INNER JOIN trans_sales_order tso ON tso.id = dp.id_sales_order
                LEFT JOIN ref_rekening rr ON rr.id = dp.type_dp
                LEFT JOIN ref_konsumen rk ON rk.id = tso.id_konsumen
                WHERE tso.active = 1 AND dp.active = 1 AND dp.nominal > 0
                  AND dp.tgl_dp >= ? AND dp.tgl_dp <= ?

                UNION ALL

                SELECT
                    'Customer Receipt' AS jenis_trx,
                    tcr.tgl_transaksi AS tgl_transaksi,
                    tcr.kode_cr AS kode_transaksi,
                    COALESCE(rk.nama, '-') AS nama_buyer,
                    COALESCE(NULLIF(TRIM(rk.npwp), ''), '-') AS npwp_buyer,
                    COALESCE(CONCAT(rr.rekening_no, ' - ', rr.rekening_bank), '-') AS tipe_bayar,
                    tcr.total_bayar AS nominal
                FROM trans_customer_receipt tcr
                LEFT JOIN ref_rekening rr ON rr.id = tcr.id_rekening
                LEFT JOIN ref_konsumen rk ON rk.id = tcr.id_konsumen
                WHERE tcr.active = 1 AND tcr.total_bayar > 0
                  AND tcr.tgl_transaksi >= ? AND tcr.tgl_transaksi <= ?

                ORDER BY tgl_transaksi ASC, kode_transaksi ASC
            ";
            $rows = $this->db->query($sqlUangMasuk, [$startDate, $endDate, $startDate, $endDate])->getResult();
        }

        $totalOmzet = 0.0;
        $totalPpnKeluaran = 0.0;
        $totalPphEstimasi = 0.0;

        foreach ($rows as &$r) {
            $nom = (float)($r->nominal ?? 0);
            $r->dpp = $nom;
            $r->ppn_estimasi = $isPkp ? round($nom * ($ppnTarif / 100), 2) : 0.0;
            $r->pph_estimasi = ($skemaPph === 'PPH_FINAL_05') ? round($nom * ($pphTarif / 100), 2) : 0.0;

            $totalOmzet += $nom;
            $totalPpnKeluaran += $r->ppn_estimasi;
            $totalPphEstimasi += $r->pph_estimasi;
        }
        unset($r);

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
}
