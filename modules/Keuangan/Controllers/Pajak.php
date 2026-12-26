<?php

namespace Modules\Keuangan\Controllers;

use App\Controllers\BaseController;
use Modules\Keuangan\Models\Mpajak;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Pajak extends BaseController
{
    private $url_v = "Modules\Keuangan\Views";
    protected $mpajak;

    public function __construct()
    {
        $this->MOD_ALIAS = "MOD_KEUANGAN_PAJAK";
        $this->mpajak = new Mpajak();
    }

    public function index()
    {
        if (!$this->auth->loggedIn()) {
            return redirect()->to('/auth/login');
        }
        if (!in_array((int)session()->get('role_id'), [1, 2], true)) {
            return redirect()->to('/')->with('err', 'Menu Pajak Perusahaan hanya untuk Superadmin dan Admin Aplikasi.');
        }

        $this->data['titlehead'] = "Pajak Perusahaan";
        $this->data['companies'] = $this->mpajak->getPerusahaanList();
        $this->data['tahun_list'] = range((int)date('Y') + 1, 2025);
        $this->data['bulan_list'] = [
            'all' => 'Semua Bulan (1 Tahun)',
            '1' => 'Januari',
            '2' => 'Februari',
            '3' => 'Maret',
            '4' => 'April',
            '5' => 'Mei',
            '6' => 'Juni',
            '7' => 'Juli',
            '8' => 'Agustus',
            '9' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember',
        ];

        return view($this->url_v . '\vpajak', $this->data);
    }

    public function saveSetting()
    {
        if (!$this->auth->loggedIn()) {
            return $this->response->setJSON(['status' => false, 'message' => 'Sesi berakhir, silakan login ulang.']);
        }
        if (!in_array((int)session()->get('role_id'), [1, 2], true)) {
            return $this->response->setJSON(['status' => false, 'message' => 'Akses ditolak: hanya Superadmin dan Admin Aplikasi.']);
        }

        $id = (int)$this->request->getPost('id');
        if (empty($id)) {
            return $this->response->setJSON(['status' => false, 'message' => 'Perusahaan tidak valid.']);
        }

        $isPkp = ((int)$this->request->getPost('is_pkp') === 1) ? 1 : 0;
        $ppnTarif = (float)($this->request->getPost('ppn_tarif') ?: 11);
        $npwp = trim((string)($this->request->getPost('npwp') ?? ''));
        $catatan = trim((string)($this->request->getPost('catatan_pajak') ?? ''));

        $ok = $this->mpajak->saveSettingPerusahaan($id, [
            'npwp' => $npwp,
            'is_pkp' => $isPkp,
            'ppn_tarif' => $ppnTarif,
            'skema_pph' => 'AUTO',
            'catatan_pajak' => $catatan,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON([
            'status' => (bool)$ok,
            'message' => $ok ? 'Pengaturan pajak perusahaan berhasil disimpan.' : 'Gagal menyimpan pengaturan pajak.',
        ]);
    }

    public function preview()
    {
        if (!$this->auth->loggedIn()) {
            return $this->response->setJSON(['status' => false, 'message' => 'Sesi berakhir.']);
        }
        if (!in_array((int)session()->get('role_id'), [1, 2], true)) {
            return $this->response->setJSON(['status' => false, 'message' => 'Akses ditolak.']);
        }

        $idPerusahaan = (int)$this->request->getPost('id_perusahaan');
        $tahun = (int)($this->request->getPost('tahun') ?: date('Y'));
        $bulan = $this->request->getPost('bulan') ?: 'all';

        $res = $this->mpajak->getLaporanPajakData($idPerusahaan, $tahun, $bulan);
        if (!$res) {
            return $this->response->setJSON(['status' => false, 'message' => 'Data perusahaan tidak ditemukan.']);
        }

        return $this->response->setJSON([
            'status' => true,
            'data' => $res,
        ]);
    }

    public function selisihDetail()
    {
        if (!$this->auth->loggedIn()) {
            return $this->response->setJSON(['status' => false, 'message' => 'Sesi berakhir.']);
        }
        if (!in_array((int)session()->get('role_id'), [1, 2], true)) {
            return $this->response->setJSON(['status' => false, 'message' => 'Akses ditolak.']);
        }

        $idPerusahaan = (int)$this->request->getPost('id_perusahaan');
        $tahun = (int)($this->request->getPost('tahun') ?: date('Y'));
        $bulan = $this->request->getPost('bulan') ?: 'all';

        $res = $this->mpajak->getSelisihDetail($idPerusahaan, $tahun, $bulan);

        return $this->response->setJSON([
            'status' => true,
            'data' => $res,
        ]);
    }

    public function exportExcel($idPerusahaan, $tahun, $bulan = 'all')
    {
        if (!$this->auth->loggedIn()) {
            return redirect()->to('/auth/login');
        }
        if (!in_array((int)session()->get('role_id'), [1, 2], true)) {
            return redirect()->to('/');
        }

        $res = $this->mpajak->getLaporanPajakData((int)$idPerusahaan, (int)$tahun, $bulan);
        if (!$res) {
            return redirect()->back();
        }

        $company = $res['company'];
        $setting = $res['setting'];
        $summary = $res['summary'];
        $rows = $res['rows'];

        $namaPerusahaan = strtoupper($company->nama_resmi ?: $company->nama_perusahaan);
        $periodeLabel = ($bulan === 'all' || empty($bulan)) ? "TAHUN {$tahun}" : ("BULAN {$bulan} / {$tahun}");
        $fileName = "Laporan-Pajak-{$namaPerusahaan}-{$tahun}-{$bulan}.xlsx";

        $sheets = new Spreadsheet();
        $gets = $sheets->getActiveSheet();
        $gets->setTitle('Rekap Pajak');

        $isPkp = !empty($setting['is_pkp']);
        $showRowPph = ($setting['skema_pph'] === 'PPH_FINAL_05');

        $headers = ['NO', 'TANGGAL', 'NO INVOICE', 'BUYER', 'NPWP BUYER', 'OMZET / DPP'];
        if ($isPkp) {
            $headers[] = 'PPN KELUARAN';
        }
        if ($showRowPph) {
            $headers[] = 'ESTIMASI PPH';
        }

        $colLetters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
        $cols = array_slice($colLetters, 0, count($headers));
        $lastCol = end($cols);

        // Header 3 baris standar enterprise
        $gets->mergeCells("A1:{$lastCol}1");
        $gets->setCellValue('A1', 'REKAPITULASI PAJAK PERUSAHAAN (' . $setting['status_pkp_label'] . ' - ' . $setting['skema_pph'] . ')');
        $gets->getStyle('A1')->getFont()->setName('Arial Narrow')->setSize(13)->setBold(true);
        $gets->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $gets->mergeCells("A2:{$lastCol}2");
        $gets->setCellValue('A2', 'PERUSAHAAN : ' . $namaPerusahaan . ' (NPWP: ' . ($company->npwp ?: '-') . ')');
        $gets->getStyle('A2')->getFont()->setName('Arial Narrow')->setSize(11)->setBold(true);
        $gets->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $gets->mergeCells("A3:{$lastCol}3");
        $gets->setCellValue('A3', 'PERIODE : ' . $periodeLabel);
        $gets->getStyle('A3')->getFont()->setName('Arial Narrow')->setSize(10)->setBold(true);
        $gets->getStyle('A3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        foreach ($cols as $idx => $col) {
            $gets->setCellValue($col . '4', $headers[$idx]);
            $gets->getStyle($col . '4')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('C5D9F1');
            $gets->getStyle($col . '4')->getFont()->setName('Arial Narrow')->setSize(11)->setBold(true);
            $gets->getStyle($col . '4')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $gets->getStyle($col . '4')->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        }
        $gets->setAutoFilter("A4:{$lastCol}4");

        $ix = 5;
        $no = 1;
        foreach ($rows as $r) {
            $gets->setCellValue('A' . $ix, $no++)
                ->setCellValue('B' . $ix, $r->tgl_transaksi)
                ->setCellValue('C' . $ix, $r->kode_invoice ?? '-')
                ->setCellValue('D' . $ix, $r->nama_buyer)
                ->setCellValue('E' . $ix, $r->npwp_buyer ?? '-')
                ->setCellValue('F' . $ix, (float)$r->dpp);
            $nextColIdx = 6;
            if ($isPkp) {
                $gets->setCellValue($colLetters[$nextColIdx++] . $ix, (float)$r->ppn_estimasi);
            }
            if ($showRowPph) {
                $gets->setCellValue($colLetters[$nextColIdx++] . $ix, (float)$r->pph_estimasi);
            }

            $gets->getStyle("F{$ix}:{$lastCol}{$ix}")->getNumberFormat()->setFormatCode('#,##0.00');
            $gets->getStyle("A{$ix}:{$lastCol}{$ix}")->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            $ix++;
        }

        $gets->mergeCells("A{$ix}:E{$ix}");
        $gets->setCellValue("A{$ix}", 'TOTAL');
        $gets->setCellValue("F{$ix}", $summary['total_omzet']);
        $nextColIdx = 6;
        if ($isPkp) {
            $gets->setCellValue($colLetters[$nextColIdx++] . $ix, $summary['total_ppn_keluaran']);
        }
        if ($showRowPph) {
            $gets->setCellValue($colLetters[$nextColIdx++] . $ix, $summary['total_pph_estimasi']);
        }
        $gets->getStyle("A{$ix}:{$lastCol}{$ix}")->getFont()->setBold(true);
        $gets->getStyle("A{$ix}:{$lastCol}{$ix}")->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('C5D9F1');
        $gets->getStyle("F{$ix}:{$lastCol}{$ix}")->getNumberFormat()->setFormatCode('#,##0.00');
        $gets->getStyle("A{$ix}:{$lastCol}{$ix}")->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        // Blok Ringkasan Laba Rugi (dan Rincian PPh Badan hanya jika skema aktif = PPH_BADAN)
        if (!empty($res['pph_badan_detail'])) {
            $pb = $res['pph_badan_detail'];
            $rx = $ix + 2;
            $gets->mergeCells("A{$rx}:{$lastCol}{$rx}");
            $gets->setCellValue("A{$rx}", $setting['skema_pph'] === 'PPH_BADAN' ? 'RINGKASAN LABA RUGI & PERHITUNGAN PPH BADAN (PASAL 31E)' : 'RINGKASAN LABA RUGI PERUSAHAAN');
            $gets->getStyle("A{$rx}")->getFont()->setName('Arial Narrow')->setSize(11)->setBold(true);
            $gets->getStyle("A{$rx}:{$lastCol}{$rx}")->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('C5D9F1');
            $gets->getStyle("A{$rx}:{$lastCol}{$rx}")->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

            $ringkasanRows = [
                ['Total Omzet / Penjualan (Sales Invoice Approved)', $summary['total_omzet']],
                ['Total Biaya Produksi (Pemakaian Bahan/BTK)', $pb['total_pembelian']],
                ['Total Beban Operasional', $pb['total_beban']],
                ['Laba Bersih Estimasi', $pb['laba_bersih']],
                ['Info Pembanding Cash-In (Menu Laba Rugi: DP + CR)', $pb['cash_in_laba_rugi']],
                ['Selisih Beda Waktu / Uang Muka (Non-Objek PPh)', $pb['selisih_cash_in']],
            ];
            if ($setting['skema_pph'] === 'PPH_BADAN') {
                $ringkasanRows[] = ['Porsi Laba Kena Tarif 11% (Fasilitas 4,8M)', $pb['laba_fasilitas_11']];
                $ringkasanRows[] = ['Pajak Porsi 11%', $pb['pajak_fasilitas_11']];
                $ringkasanRows[] = ['Porsi Laba Kena Tarif 22% (Non-Fasilitas)', $pb['laba_non_fasilitas_22']];
                $ringkasanRows[] = ['Pajak Porsi 22%', $pb['pajak_non_fasilitas_22']];
                $ringkasanRows[] = ['Total Estimasi PPh Badan (Pasal 31E)', $pb['total_pajak_badan']];
                $ringkasanRows[] = ['Estimasi Angsuran PPh 25 / Bulan', $pb['angsuran_pph25_bulanan']];
            }
            foreach ($ringkasanRows as $rInfo) {
                $rx++;
                $gets->mergeCells("A{$rx}:E{$rx}");
                if ($lastCol !== 'F') {
                    $gets->mergeCells("F{$rx}:{$lastCol}{$rx}");
                }
                $gets->setCellValue("A{$rx}", $rInfo[0]);
                $gets->setCellValue("F{$rx}", $rInfo[1]);
                $gets->getStyle("F{$rx}")->getNumberFormat()->setFormatCode('#,##0.00');
                $gets->getStyle("A{$rx}:{$lastCol}{$rx}")->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            }
        }

        $gets->getColumnDimension('A')->setWidth(6);
        $gets->getColumnDimension('B')->setWidth(14);
        $gets->getColumnDimension('C')->setWidth(18);
        $gets->getColumnDimension('D')->setWidth(30);
        $gets->getColumnDimension('E')->setWidth(22);
        $gets->getColumnDimension('F')->setWidth(18);
        $gets->getColumnDimension('G')->setWidth(18);
        $gets->getColumnDimension('H')->setWidth(18);

        $writer = new Xlsx($sheets);
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');
        ob_end_clean();
        $writer->save('php://output');
        exit;
    }
}
