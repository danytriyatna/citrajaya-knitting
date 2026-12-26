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
        $skemaPph = (string)($company->skema_pph ?? 'NON_PAJAK');
        $pphTarif = (float)($company->pph_tarif ?? 0.50);

        $tahunInt = (int)$tahun;
        $bulanInt = ($bulan !== null && $bulan !== '' && $bulan !== 'all') ? (int)$bulan : null;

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

        // Jika skema PPh Badan, hitung Pembelian (PO) + Beban Operasional (trans_akun_det) + Tarif Pasal 31E
        $totalPembelian = 0.0;
        $totalBebanKeuangan = 0.0;
        $labaBersih = 0.0;
        $pphBadanDetail = null;

        if ($skemaPph === 'PPH_BADAN') {
            $builderPo = $this->db->table('trans_po_header ad');
            $builderPo->select('COALESCE(SUM(ad.total), 0) AS total_po', false);
            $builderPo->where('ad.active', 1);
            $builderPo->where('EXTRACT(YEAR FROM ad.po_date) =', $tahunInt);
            if ($bulanInt !== null) {
                $builderPo->where('EXTRACT(MONTH FROM ad.po_date) =', $bulanInt);
            }
            $rowPo = $builderPo->get()->getRow();
            $totalPembelian = (float)($rowPo->total_po ?? 0);

            $builderBeban = $this->db->table('trans_akun_det ai');
            $builderBeban->select('COALESCE(SUM(ai.jumlah), 0) AS total_beban', false);
            $builderBeban->join('trans_akun ay', 'ai.trans_akun_id = ay.id', 'inner');
            $builderBeban->where('ai.active', 1);
            $builderBeban->where('ay.active', 1);
            $builderBeban->where('EXTRACT(YEAR FROM ay.trans_akun_date) =', $tahunInt);
            if ($bulanInt !== null) {
                $builderBeban->where('EXTRACT(MONTH FROM ay.trans_akun_date) =', $bulanInt);
            }
            $rowBeban = $builderBeban->get()->getRow();
            $totalBebanKeuangan = (float)($rowBeban->total_beban ?? 0);

            $labaBersih = max(0.0, $totalOmzet - $totalPembelian - $totalBebanKeuangan);

            $batasFasilitas = 4800000000.0;
            $batasMax31E = 50000000000.0;
            $tarifNormal = $pphTarif > 0 ? ($pphTarif / 100.0) : 0.22;
            $tarifDiskon = $tarifNormal * 0.5;

            if ($labaBersih <= 0 || $totalOmzet <= 0) {
                $labaFasilitas = 0.0;
                $labaNonFasilitas = 0.0;
            } elseif ($totalOmzet <= $batasFasilitas) {
                $labaFasilitas = $labaBersih;
                $labaNonFasilitas = 0.0;
            } elseif ($totalOmzet <= $batasMax31E) {
                $labaFasilitas = round($labaBersih * ($batasFasilitas / $totalOmzet), 2);
                $labaNonFasilitas = max(0.0, round($labaBersih - $labaFasilitas, 2));
            } else {
                $labaFasilitas = 0.0;
                $labaNonFasilitas = $labaBersih;
            }

            $pajakFasilitas = round($labaFasilitas * $tarifDiskon, 2);
            $pajakNonFasilitas = round($labaNonFasilitas * $tarifNormal, 2);
            $totalPphEstimasi = round($pajakFasilitas + $pajakNonFasilitas, 2);

            $pphBadanDetail = [
                'total_pembelian' => round($totalPembelian, 2),
                'total_beban' => round($totalBebanKeuangan, 2),
                'laba_bersih' => round($labaBersih, 2),
                'laba_fasilitas_11' => $labaFasilitas,
                'pajak_fasilitas_11' => $pajakFasilitas,
                'laba_non_fasilitas_22' => $labaNonFasilitas,
                'pajak_non_fasilitas_22' => $pajakNonFasilitas,
                'angsuran_pph25_bulanan' => round($totalPphEstimasi / 12, 2),
            ];
        }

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
