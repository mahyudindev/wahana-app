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
        $tickets = $this->reports->ticketBreakdown($period['from_utc'], $period['to_utc'], $filters);
        $expenses = $this->reports->expenseRowsForExport($period['from_utc'], $period['to_utc'], $filters);
        $transactions = $this->reports->transactionRowsForExport($period['from_utc'], $period['to_utc'], $filters);

        $spreadsheet = new Spreadsheet;
        $this->buildSummarySheet($spreadsheet->getActiveSheet(), $settings->playground_name, $period, $overview, $daily);
        $this->buildTransactionSheet($spreadsheet->createSheet(), $transactions);
        $this->buildExpenseSheet($spreadsheet->createSheet(), $expenses);
        $this->buildTicketSheet($spreadsheet->createSheet(), $tickets);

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
     * @param  array<string, int>  $overview
     * @param  list<array<string, mixed>>  $daily
     */
    private function buildSummarySheet(Worksheet $sheet, string $title, array $period, array $overview, array $daily): void
    {
        $sheet->setTitle('Ringkasan Laporan');
        $sheet->setCellValue('A1', "{$title} - Ringkasan Laporan Keuangan");
        $sheet->setCellValue('A2', "Periode (WIB): {$period['from_wib']} s/d {$period['to_wib']}");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $kpis = [
            ['Pendapatan Tiket Masuk Kotor', $overview['gross_ticket_revenue']],
            ['Total Refund / Reversal', $overview['refund_total']],
            ['Pendapatan Tiket Masuk Bersih', $overview['net_ticket_revenue']],
            ['Pendapatan Biaya Kartu', $overview['card_fee_revenue']],
            ['Total Pengeluaran Operasional', $overview['total_expenses']],
            ['Laba Bersih Operasional (Tiket + Kartu - Pengeluaran)', $overview['operating_net_income']],
            ['Volume Top-Up Wallet (Kewajiban / Liability)', $overview['topup_volume']],
            ['Total Saldo Wallet Mengendap (Liability)', $overview['outstanding_wallet_liability']],
            ['Total Pengunjung Masuk (Orang)', $overview['guest_count']],
            ['Jumlah Transaksi Masuk', $overview['entry_count']],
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
            ->setCellValue("B{$dailyStart}", 'Pendapatan Tiket')
            ->setCellValue("C{$dailyStart}", 'Refund')
            ->setCellValue("D{$dailyStart}", 'Biaya Kartu')
            ->setCellValue("E{$dailyStart}", 'Pengeluaran')
            ->setCellValue("F{$dailyStart}", 'Laba Bersih')
            ->setCellValue("G{$dailyStart}", 'Volume Top-Up');
        $this->styleHeaderRow($sheet, "A{$dailyStart}:G{$dailyStart}");

        foreach ($daily as $i => $d) {
            $r = $dailyStart + 1 + $i;
            $sheet->setCellValue("A{$r}", $d['date'])
                ->setCellValue("B{$r}", $d['ticket_revenue'])
                ->setCellValue("C{$r}", $d['refund_total'])
                ->setCellValue("D{$r}", $d['card_fee_revenue'])
                ->setCellValue("E{$r}", $d['expenses'])
                ->setCellValue("F{$r}", $d['operating_net'])
                ->setCellValue("G{$r}", $d['topup_volume']);
            $sheet->getStyle("B{$r}:G{$r}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
        }

        $this->autoSizeColumns($sheet, 'A', 'G');
    }

    /**
     * @param  list<array<string, mixed>>  $transactions
     */
    private function buildTransactionSheet(Worksheet $sheet, array $transactions): void
    {
        $sheet->setTitle('Laporan Transaksi');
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

    /**
     * @param  list<array<string, mixed>>  $expenses
     */
    private function buildExpenseSheet(Worksheet $sheet, array $expenses): void
    {
        $sheet->setTitle('Laporan Pengeluaran');
        $sheet->fromArray([
            'No. Pengeluaran', 'Waktu (WIB)', 'Kategori', 'Judul', 'Metode', 'Nominal', 'Dicatat Oleh', 'Catatan',
        ], null, 'A1');
        $this->styleHeaderRow($sheet, 'A1:H1');

        foreach ($expenses as $i => $e) {
            $r = $i + 2;
            $sheet->setCellValue("A{$r}", $e['expense_number'])
                ->setCellValue("B{$r}", $e['spent_at_wib'])
                ->setCellValue("C{$r}", $e['category_label'])
                ->setCellValue("D{$r}", $e['title'])
                ->setCellValue("E{$r}", $e['payment_method'])
                ->setCellValue("F{$r}", $e['amount'])
                ->setCellValue("G{$r}", $e['staff_name'])
                ->setCellValue("H{$r}", $e['notes']);
            $sheet->getStyle("F{$r}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
        }

        $this->autoSizeColumns($sheet, 'A', 'H');
    }

    /**
     * @param  list<array<string, mixed>>  $tickets
     */
    private function buildTicketSheet(Worksheet $sheet, array $tickets): void
    {
        $sheet->setTitle('Paket & Tiket');
        $sheet->fromArray(['Kode', 'Nama Paket / Tiket', 'Transaksi', 'Unit Terjual', 'Total Pengunjung', 'Pendapatan'], null, 'A1');
        $this->styleHeaderRow($sheet, 'A1:F1');

        foreach ($tickets as $i => $t) {
            $r = $i + 2;
            $sheet->setCellValue("A{$r}", $t['ticket_code'])
                ->setCellValue("B{$r}", $t['ticket_name'])
                ->setCellValue("C{$r}", $t['tx_count'])
                ->setCellValue("D{$r}", $t['qty_sold'])
                ->setCellValue("E{$r}", $t['guest_count'])
                ->setCellValue("F{$r}", $t['gross_revenue']);
            $sheet->getStyle("F{$r}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
        }

        $this->autoSizeColumns($sheet, 'A', 'F');
    }

    private function styleHeaderRow(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '12417C']],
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
