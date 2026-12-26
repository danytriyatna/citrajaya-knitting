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
            COALESCE(rk.nama_konsumen, '-') AS nama_buyer,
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

        // Jika skema PPh Badan, ambil estimasi HPP & Beban Operasional dari jurnal keuangan / pembelian
        $totalBebanKeuangan = 0.0;
        if ($skemaPph === 'PPH_BADAN') {
            $builderBeban = $this->db->table('t_akun_transaksi tat');
            $builderBeban->select('COALESCE(SUM(tatd.nominal), 0) AS total_beban', false);
            $builderBeban->join('t_akun_transaksi_det tatd', 'tatd.id_header = tat.id', 'inner');
            $builderBeban->where('tat.active', 1);
            $builderBeban->where('tat.jenis_transaksi', 2);
            $builderBeban->where('EXTRACT(YEAR FROM tat.tanggal) =', $tahunInt);
            if ($bulanInt !== null) {
                $builderBeban->where('EXTRACT(MONTH FROM tat.tanggal) =', $bulanInt);
            }
            $rowBeban = $builderBeban->get()->getRow();
            $totalBebanKeuangan = (float)($rowBeban->total_beban ?? 0);

            $labaEstimasi = max(0, $totalOmzet - $totalBebanKeuangan);
            $totalPphEstimasi = round($labaEstimasi * ($pphTarif / 100), 2);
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
                'total_beban' => round($totalBebanKeuangan, 2),
                'total_pph_estimasi' => round($totalPphEstimasi, 2),
            ],
            'rows' => $invoices,
        ];
    }
}
