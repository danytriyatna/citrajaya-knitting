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
        $rawSkema = (string)($company->skema_pph ?? 'NON_PAJAK');
        $isPajakAktif = ($rawSkema !== 'NON_PAJAK');

        $tahunInt = (int)$tahun;
        $bulanInt = ($bulan !== null && $bulan !== '' && $bulan !== 'all') ? (int)$bulan : null;

        // Tentukan skema PPh OTOMATIS berdasarkan total omzet 1 tahun penuh perusahaan tsb:
        // - Tidak Aktif -> NON_PAJAK
        // - Aktif & Omzet Tahunan <= 4,8M -> PPH_FINAL_05 (0,5%)
        // - Aktif & Omzet Tahunan >  4,8M -> PPH_BADAN (Pasal 31E: 11% + 22%)
        $omzetTahunan = 0.0;
        if ($isPajakAktif) {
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
        } else {
            $skemaPph = 'NON_PAJAK';
            $pphTarif = 0.0;
        }

        // Ambil Sales Invoice Approved milik perusahaan terkait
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

        $invoices = $builderInv->get()->getResult();

        $totalOmzet = 0.0;
        $totalPpnKeluaran = 0.0;
        $totalPphEstimasi = 0.0;

        foreach ($invoices as &$inv) {
            $dpp = (float)$inv->dpp;
            $ppnTercatat = (float)$inv->ppn_tercatat;
            $grandTotal = (float)$inv->grand_total;

            // Jika omzet DPP 0 tapi grand_total terisi, fallback ke grand_total
            if ($dpp <= 0 && $grandTotal > 0) {
                $dpp = $grandTotal;
                $inv->dpp = $dpp;
            }

            // Hitung PPN Keluaran dinamis berdasarkan settingan PKP perusahaan
            $ppnHitung = 0.0;
            if ($isPkp) {
                $ppnHitung = $ppnTercatat > 0 ? $ppnTercatat : round($dpp * ($ppnTarif / 100), 2);
            }

            // Hitung PPh per transaksi jika skema PPh Final (0.5% dari omzet)
            $pphBaris = 0.0;
            if ($skemaPph === 'PPH_FINAL_05') {
                $pphBaris = round($dpp * ($pphTarif / 100), 2);
            }

            $inv->ppn_estimasi = $ppnHitung;
            $inv->pph_estimasi = $pphBaris;

            $totalOmzet += $dpp;
            $totalPpnKeluaran += $ppnHitung;
            $totalPphEstimasi += $pphBaris;
        }
        unset($inv);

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
        $totalPembelian = $totalBiayaProduksi;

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
                'jumlah_invoice' => count($invoices),
                'total_omzet' => round($totalOmzet, 2),
                'total_ppn_keluaran' => round($totalPpnKeluaran, 2),
                'total_pembelian' => round($totalPembelian, 2),
                'total_beban' => round($totalBebanKeuangan, 2),
                'laba_bersih' => round($labaBersih, 2),
                'total_pph_estimasi' => round($totalPphEstimasi, 2),
            ],
            'pph_badan_detail' => $pphBadanDetail,
            'rows' => $invoices,
        ];
    }
}
