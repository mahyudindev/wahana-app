<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PosDevice;
use App\Models\User;
use App\Models\Wahana;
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
        $filters = $request->only(['period', 'from', 'to', 'pos_device_id', 'actor_user_id', 'wahana_id', 'type']);
        $period = $this->reports->resolvePeriod($filters);

        return Inertia::render('Reports/Index', [
            'filters' => [
                'period' => $filters['period'] ?? 'this_month',
                'from' => $period['from_wib'],
                'to' => $period['to_wib'],
                'pos_device_id' => $filters['pos_device_id'] ?? '',
                'actor_user_id' => $filters['actor_user_id'] ?? '',
                'wahana_id' => $filters['wahana_id'] ?? '',
                'type' => $filters['type'] ?? '',
            ],
            'overview' => $this->reports->overview($period['from_utc'], $period['to_utc'], $filters),
            'dailySeries' => $this->reports->dailySeries($period['from_utc'], $period['to_utc'], $filters),
            'wahanaBreakdown' => $this->reports->wahanaBreakdown($period['from_utc'], $period['to_utc'], $filters),
            'hourlyTraffic' => $this->reports->hourlyTraffic($period['from_utc'], $period['to_utc'], $filters),
            'shifts' => $this->reports->cashierShifts($period['from_utc'], $period['to_utc']),
            'topMembers' => $this->reports->topActiveMembers($period['from_utc'], $period['to_utc']),
            'devices' => PosDevice::query()->select(['id', 'device_code', 'name'])->orderBy('device_code')->get(),
            'staffList' => User::query()->select(['id', 'name', 'role'])->orderBy('name')->get(),
            'wahanaList' => Wahana::query()->select(['id', 'code', 'name'])->orderBy('name')->get(),
        ]);
    }

    public function exportPdf(Request $request): HttpResponse
    {
        $filters = $request->only(['period', 'from', 'to', 'pos_device_id', 'actor_user_id', 'wahana_id', 'type']);
        $this->audit->log('report.exported', 'report', 'pdf', $filters, $request->user(), null, $request);

        return $this->pdfExporter->download($filters, $request->user()->name);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $filters = $request->only(['period', 'from', 'to', 'pos_device_id', 'actor_user_id', 'wahana_id', 'type']);
        $this->audit->log('report.exported', 'report', 'excel', $filters, $request->user(), null, $request);

        return $this->excelExporter->download($filters);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $request->only(['period', 'from', 'to', 'pos_device_id', 'actor_user_id', 'wahana_id', 'type']);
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
