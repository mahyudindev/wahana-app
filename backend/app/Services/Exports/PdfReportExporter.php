<?php

namespace App\Services\Exports;

use App\Models\Setting;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class PdfReportExporter
{
    public function __construct(private readonly ReportService $reports) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function download(array $filters, string $generatedBy): Response
    {
        $period = $this->reports->resolvePeriod($filters);
        $settings = Setting::current();
        $logoPath = public_path('images/playground-logo.jpg');
        $logoDataUri = file_exists($logoPath)
            ? 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('reports.pdf', [
            'settings' => $settings,
            'logoDataUri' => $logoDataUri,
            'period' => $period,
            'generatedBy' => $generatedBy,
            'generatedAtWib' => now()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s').' WIB',
            'overview' => $this->reports->overview($period['from_utc'], $period['to_utc'], $filters),
            'daily' => $this->reports->dailySeries($period['from_utc'], $period['to_utc'], $filters),
            'wahana' => $this->reports->wahanaBreakdown($period['from_utc'], $period['to_utc'], $filters),
            'shifts' => $this->reports->cashierShifts($period['from_utc'], $period['to_utc']),
            'transactions' => $this->reports->transactionRowsForExport($period['from_utc'], $period['to_utc'], $filters, 150),
        ])->setPaper('a4', 'portrait');

        return $pdf->download("laporan-playground-{$period['from_wib']}-sd-{$period['to_wib']}.pdf");
    }
}
