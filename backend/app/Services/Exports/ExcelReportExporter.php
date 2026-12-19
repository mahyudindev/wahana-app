<?php

namespace App\Services\Exports;

use App\Models\Setting;
use App\Services\ReportService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelReportExporter
{
    private const CURRENCY_FORMAT = '"Rp "#,##0';

    public function __construct(private readonly ReportService $reports) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function download(array $filters): StreamedResponse
    {
        $period = $this->reports->resolvePeriod($filters);
        $settings = Setting::current();
        $overview = $this->reports->overview($period['from_utc'], $period['to_utc'], $filters);
        $daily = $this->reports->dailySeries($period['from_utc'], $period['to_utc'], $filters);
        $wahana = $this->reports->wahanaBreakdown($period['from_utc'], $period['to_utc'], $filters);
        $shifts = $this->reports->cashierShifts($period['from_utc'], $period['to_utc']);
        $transactions = $this->reports->transactionRowsForExport($period['from_utc'], $period['to_utc'], $filters);

        $spreadsheet = new Spreadsheet;
        $this->buildSummarySheet($spreadsheet->getActiveSheet(), $settings->playground_name, $period, $overview, $daily);
        $this->buildWahanaSheet($spreadsheet->createSheet(), $wahana);
        $this->buildShiftSheet($spreadsheet->createSheet(), $shifts);
        $this->buildTransactionSheet($spreadsheet->createSheet(), $transactions);

        $filename = "laporan-playground-{$period['from_wib']}-sd-{$period['to_wib']}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @param  array<string, mixed>  $period
     * @param  array<string, mixed>  $overview
     * @param  list<array<string, mixed>>  $daily
     */
    private function buildSummarySheet(Worksheet $sheet, string $title, array $period, array $overview, array $daily): void
    {
        $sheet->setTitle('Ringkasan KPI');
        $sheet->setCellValue('A1', "{$title} - Laporan Keuangan & Operasional");
        $sheet->setCellValue('A2', "Periode (WIB): {$period['from_wib']} s/d {$period['to_wib']}");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $kpis = [
            ['Pendapatan Bermain Kotor (Gross Play Revenue)', $overview['gross_play_revenue']],
            ['Total Refund / Reversal', $overview['refund_total']],
            ['Pendapatan Bermain Bersih (Net Play Revenue)', $overview['net_play_revenue']],
            ['Pendapatan Biaya Kartu (Issuance & Penggantian)', $overview['card_fee_revenue']],
            ['Volume Top-Up Wallet (Kewajiban / Liability)', $overview['topup_volume']],
            ['Kas Tunai Diterima (Top-Up + Biaya Kartu)', $overview['cash_collected']],
            ['Non-Tunai Diterima', $overview['noncash_collected']],
            ['Total Saldo Wallet Member Mengendap (Liability)', $overview['outstanding_wallet_liability']],
            ['Jumlah Transaksi Bermain', $overview['play_count']],
            ['Jumlah Transaksi Top-Up', $overview['topup_count']],
        ];

        $row = 4;
        $sheet->setCellValue("A{$row}", 'Metrik')->setCellValue("B{$row}", 'Nilai');
        $this->styleHeaderRow($sheet, "A{$row}:B{$row}");

        foreach ($kpis as $idx => [$label, $val]) {
            $r = $row + 1 + $idx;
            $sheet->setCellValue("A{$r}", $label)->setCellValue("B{$r}", $val);
            if ($idx < 8) {
                $sheet->getStyle("B{$r}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
            }
        }

        $dailyStart = 16;
        $sheet->setCellValue("A{$dailyStart}", 'Tanggal (WIB)')
            ->setCellValue("B{$dailyStart}", 'Play Revenue')
            ->setCellValue("C{$dailyStart}", 'Refund')
            ->setCellValue("D{$dailyStart}", 'Net Play Revenue')
            ->setCellValue("E{$dailyStart}", 'Biaya Kartu')
            ->setCellValue("F{$dailyStart}", 'Volume Top-Up')
            ->setCellValue("G{$dailyStart}", 'Jumlah Tx');
        $this->styleHeaderRow($sheet, "A{$dailyStart}:G{$dailyStart}");

        foreach ($daily as $i => $d) {
            $r = $dailyStart + 1 + $i;
            $sheet->setCellValue("A{$r}", $d['date'])
                ->setCellValue("B{$r}", $d['play_revenue'])
                ->setCellValue("C{$r}", $d['refund_total'])
                ->setCellValue("D{$r}", $d['net_play_revenue'])
                ->setCellValue("E{$r}", $d['card_fee_revenue'])
                ->setCellValue("F{$r}", $d['topup_volume'])
                ->setCellValue("G{$r}", $d['tx_count']);
            $sheet->getStyle("B{$r}:F{$r}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
        }

        $this->autoSizeColumns($sheet, 'A', 'G');
    }

    /**
     * @param  list<array<string, mixed>>  $wahana
     */
    private function buildWahanaSheet(Worksheet $sheet, array $wahana): void
    {
        $sheet->setTitle('Pendapatan Wahana');
        $sheet->fromArray(['Kode Wahana', 'Nama Wahana', 'Jumlah Transaksi', 'Jumlah Pengunjung', 'Pendapatan'], null, 'A1');
        $this->styleHeaderRow($sheet, 'A1:E1');

        foreach ($wahana as $i => $w) {
            $r = $i + 2;
            $sheet->setCellValue("A{$r}", $w['wahana_code'])
                ->setCellValue("B{$r}", $w['wahana_name'])
                ->setCellValue("C{$r}", $w['tx_count'])
                ->setCellValue("D{$r}", $w['guest_count'])
                ->setCellValue("E{$r}", $w['gross_revenue']);
            $sheet->getStyle("E{$r}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
        }

        $this->autoSizeColumns($sheet, 'A', 'E');
    }

    /**
     * @param  list<array<string, mixed>>  $shifts
     */
    private function buildShiftSheet(Worksheet $sheet, array $shifts): void
    {
        $sheet->setTitle('Shift & Rekonsiliasi Kas');
        $sheet->fromArray([
            'No. Shift', 'Kasir', 'Terminal', 'Status', 'Modal Awal',
            'Top-Up Tunai', 'Biaya Kartu Tunai', 'Kas Seharusnya', 'Kas Fisik', 'Selisih', 'Dibuka (WIB)', 'Ditutup (WIB)',
        ], null, 'A1');
        $this->styleHeaderRow($sheet, 'A1:L1');

        foreach ($shifts as $i => $s) {
            $r = $i + 2;
            $sheet->setCellValue("A{$r}", $s['shift_number'])
                ->setCellValue("B{$r}", $s['cashier_name'])
                ->setCellValue("C{$r}", $s['device_name'])
                ->setCellValue("D{$r}", strtoupper($s['status']))
                ->setCellValue("E{$r}", $s['opening_cash'])
                ->setCellValue("F{$r}", $s['cash_topup_total'])
                ->setCellValue("G{$r}", $s['card_fee_cash_total'])
                ->setCellValue("H{$r}", $s['expected_cash'] ?? 0)
                ->setCellValue("I{$r}", $s['actual_cash'] ?? 0)
                ->setCellValue("J{$r}", $s['cash_variance'] ?? 0)
                ->setCellValue("K{$r}", $s['opened_at_wib'])
                ->setCellValue("L{$r}", $s['closed_at_wib'] ?? '-');
            $sheet->getStyle("E{$r}:J{$r}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
        }

        $this->autoSizeColumns($sheet, 'A', 'L');
    }

    /**
     * @param  list<array<string, mixed>>  $transactions
     */
    private function buildTransactionSheet(Worksheet $sheet, array $transactions): void
    {
        $sheet->setTitle('Detail Transaksi');
        $sheet->fromArray([
            'No. Transaksi', 'Waktu (WIB)', 'Tipe', 'Metode', 'Nominal', 'Kode Member', 'Nama Member', 'Staf', 'Terminal', 'Catatan',
        ], null, 'A1');
        $this->styleHeaderRow($sheet, 'A1:J1');

        foreach ($transactions as $i => $t) {
            $r = $i + 2;
            $sheet->setCellValue("A{$r}", $t['transaction_number'])
                ->setCellValue("B{$r}", $t['transacted_at_wib'])
                ->setCellValue("C{$r}", $t['type'])
                ->setCellValue("D{$r}", $t['payment_method'])
                ->setCellValue("E{$r}", $t['total_amount'])
                ->setCellValue("F{$r}", $t['member_code'])
                ->setCellValue("G{$r}", $t['member_name'])
                ->setCellValue("H{$r}", $t['staff_name'])
                ->setCellValue("I{$r}", $t['device_name'])
                ->setCellValue("J{$r}", $t['notes']);
            $sheet->getStyle("E{$r}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
        }

        $this->autoSizeColumns($sheet, 'A', 'J');
    }

    private function styleHeaderRow(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0B1030']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
    }

    private function autoSizeColumns(Worksheet $sheet, string $startCol, string $endCol): void
    {
        foreach (range($startCol, $endCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }
}
