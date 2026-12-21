<?php

namespace App\Http\Controllers\Web;

use App\Enums\ExpenseCategory;
use App\Http\Controllers\Controller;
use App\Models\PosDevice;
use App\Models\TicketType;
use App\Services\AuditLogger;
use App\Services\Exports\ExcelReportExporter;
use App\Services\Exports\PdfReportExporter;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly PdfReportExporter $pdfExporter,
        private readonly ExcelReportExporter $excelExporter,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['period', 'from', 'to', 'pos_device_id', 'ticket_type_id', 'expense_category', 'type']);
        $rawTab = (string) $request->query('tab', 'summary');
        $activeTab = in_array($rawTab, ['summary', 'transactions', 'expenses'], true) ? $rawTab : 'summary';
        $period = $this->reports->resolvePeriod($filters);

        return Inertia::render('Reports/Index', [
            'activeTab' => $activeTab,
            'filters' => [
                'period' => $filters['period'] ?? 'this_month',
                'from' => $period['from_wib'],
                'to' => $period['to_wib'],
                'pos_device_id' => $filters['pos_device_id'] ?? '',
                'ticket_type_id' => $filters['ticket_type_id'] ?? '',
                'expense_category' => $filters['expense_category'] ?? '',
                'type' => $filters['type'] ?? '',
            ],
            'overview' => $this->reports->overview($period['from_utc'], $period['to_utc'], $filters),
            'dailySeries' => $this->reports->dailySeries($period['from_utc'], $period['to_utc'], $filters),
            'ticketBreakdown' => $this->reports->ticketBreakdown($period['from_utc'], $period['to_utc'], $filters),
            'expenseBreakdown' => $this->reports->expenseBreakdown($period['from_utc'], $period['to_utc'], $filters),
            'transactions' => $this->reports->transactionRowsForExport($period['from_utc'], $period['to_utc'], $filters, 500),
            'expenses' => $this->reports->expenseRowsForExport($period['from_utc'], $period['to_utc'], $filters, 500),
            'devices' => PosDevice::query()->select(['id', 'device_code', 'name'])->orderBy('device_code')->get(),
            'ticketList' => TicketType::query()->select(['id', 'code', 'name'])->orderBy('display_order')->get(),
            'expenseCategories' => ExpenseCategory::options(),
        ]);
    }

    public function exportPdf(Request $request): HttpResponse
    {
        $filters = $request->only(['period', 'from', 'to', 'pos_device_id', 'ticket_type_id', 'expense_category', 'type']);
        $this->audit->log('report.exported', 'report', 'pdf', $filters, $request->user(), null, $request);

        return $this->pdfExporter->download($filters, $request->user()->name);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $filters = $request->only(['period', 'from', 'to', 'pos_device_id', 'ticket_type_id', 'expense_category', 'type']);
        $this->audit->log('report.exported', 'report', 'excel', $filters, $request->user(), null, $request);

        return $this->excelExporter->download($filters);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $request->only(['period', 'from', 'to', 'pos_device_id', 'ticket_type_id', 'expense_category', 'type']);
        $period = $this->reports->resolvePeriod($filters);
        $rows = $this->reports->transactionRowsForExport($period['from_utc'], $period['to_utc'], $filters, 5000);

        $this->audit->log('report.exported', 'report', 'csv', $filters, $request->user(), null, $request);

        $filename = "transaksi-playground-{$period['from_wib']}-sd-{$period['to_wib']}.csv";

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['No Transaksi', 'Waktu WIB', 'Tipe', 'Metode', 'Nominal IDR', 'Kode Member', 'Nama Member', 'Staf', 'Terminal', 'Catatan']);
            foreach ($rows as $row) {
                fputcsv($out, array_values($row));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
