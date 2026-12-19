<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Exports\ExcelReportExporter;
use App\Services\Exports\PdfReportExporter;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly ExcelReportExporter $excelExporter,
        private readonly PdfReportExporter $pdfExporter,
    ) {}

    public function overview(Request $request): JsonResponse
    {
        $filters = $request->query();
        $period = $this->reports->resolvePeriod($filters);

        return response()->json([
            'data' => [
                'period' => ['from_wib' => $period['from_wib'], 'to_wib' => $period['to_wib']],
                'overview' => $this->reports->overview($period['from_utc'], $period['to_utc'], $filters),
                'hourly_traffic' => $this->reports->hourlyTraffic($period['from_utc'], $period['to_utc'], $filters),
            ],
        ]);
    }

    public function revenue(Request $request): JsonResponse
    {
        $filters = $request->query();
        $period = $this->reports->resolvePeriod($filters);

        return response()->json([
            'data' => [
                'period' => ['from_wib' => $period['from_wib'], 'to_wib' => $period['to_wib']],
                'daily' => $this->reports->dailySeries($period['from_utc'], $period['to_utc'], $filters),
            ],
        ]);
    }

    public function topups(Request $request): JsonResponse
    {
        $filters = $request->query();
        $period = $this->reports->resolvePeriod($filters);

        return response()->json([
            'data' => [
                'period' => ['from_wib' => $period['from_wib'], 'to_wib' => $period['to_wib']],
                'overview' => $this->reports->overview($period['from_utc'], $period['to_utc'], $filters),
                'daily' => $this->reports->dailySeries($period['from_utc'], $period['to_utc'], $filters),
            ],
        ]);
    }

    public function wahana(Request $request): JsonResponse
    {
        $filters = $request->query();
        $period = $this->reports->resolvePeriod($filters);

        return response()->json([
            'data' => [
                'period' => ['from_wib' => $period['from_wib'], 'to_wib' => $period['to_wib']],
                'wahana' => $this->reports->wahanaBreakdown($period['from_utc'], $period['to_utc'], $filters),
            ],
        ]);
    }

    public function cashiers(Request $request): JsonResponse
    {
        $filters = $request->query();
        $period = $this->reports->resolvePeriod($filters);

        return response()->json([
            'data' => [
                'period' => ['from_wib' => $period['from_wib'], 'to_wib' => $period['to_wib']],
                'shifts' => $this->reports->cashierShifts($period['from_utc'], $period['to_utc']),
            ],
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        return $this->pdfExporter->download($request->query(), $request->user()->name);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        return $this->excelExporter->download($request->query());
    }
}
