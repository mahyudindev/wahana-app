<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PosDevice;
use App\Models\Shift;
use App\Models\Transaction;
use App\Services\ReportService;
use App\Services\ShiftService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly ShiftService $shifts,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['period', 'from', 'to', 'pos_device_id']);
        $period = $this->reports->resolvePeriod($filters);

        $recentTransactions = Transaction::query()
            ->with(['member:id,member_code,full_name', 'actor:id,name', 'items:id,transaction_id,item_name,quantity'])
            ->orderByDesc('transacted_at')
            ->limit(8)
            ->get()
            ->map(fn (Transaction $t) => [
                'id' => $t->id,
                'transaction_number' => $t->transaction_number,
                'type' => $t->type->value,
                'payment_method' => $t->payment_method->value,
                'total_amount' => $t->total_amount,
                'member_name' => $t->member?->full_name ?? '-',
                'staff_name' => $t->actor->name,
                'summary' => $t->items->map(fn ($i) => "{$i->item_name} x{$i->quantity}")->implode(', ') ?: ($t->notes ?? '-'),
                'transacted_at_wib' => $t->transacted_at->copy()->setTimezone('Asia/Jakarta')->format('d/m H:i'),
            ]);

        $openShifts = Shift::query()
            ->with(['cashier:id,name,role', 'posDevice:id,device_code,name'])
            ->where('status', 'open')
            ->orderByDesc('opened_at')
            ->get()
            ->map(fn (Shift $s) => [
                'id' => $s->id,
                'shift_number' => $s->shift_number,
                'cashier_name' => $s->cashier->name,
                'device_name' => $s->posDevice?->name ?? 'Web Kasir',
                'expected_cash' => $s->computedExpectedCash(),
                'opened_at_wib' => $s->opened_at->copy()->setTimezone('Asia/Jakarta')->format('d/m H:i'),
            ]);

        $devices = PosDevice::query()
            ->select(['id', 'device_code', 'name', 'status'])
            ->orderBy('device_code')
            ->get();

        return Inertia::render('Dashboard/Index', [
            'filters' => [
                'period' => $filters['period'] ?? 'this_month',
                'from' => $period['from_wib'],
                'to' => $period['to_wib'],
                'pos_device_id' => $filters['pos_device_id'] ?? '',
            ],
            'overview' => $this->reports->overview($period['from_utc'], $period['to_utc'], $filters),
            'dailySeries' => $this->reports->dailySeries($period['from_utc'], $period['to_utc'], $filters),
            'wahanaBreakdown' => $this->reports->wahanaBreakdown($period['from_utc'], $period['to_utc'], $filters),
            'recentTransactions' => $recentTransactions,
            'openShifts' => $openShifts,
            'myOpenShift' => $this->shifts->currentOpenForUser($request->user()),
            'devices' => $devices,
        ]);
    }
}
