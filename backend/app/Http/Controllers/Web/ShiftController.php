<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShiftController extends Controller
{
    public function index(Request $request): Response
    {
        $shifts = Shift::query()
            ->with(['cashier:id,name,role', 'closedBy:id,name', 'posDevice:id,device_code,name'])
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderByDesc('opened_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Shift $s) => [
                'id' => $s->id,
                'shift_number' => $s->shift_number,
                'cashier_name' => $s->cashier->name,
                'device_name' => $s->posDevice?->name ?? 'POS',
                'status' => $s->status->value,
                'opening_cash' => $s->opening_cash,
                'cash_topup_total' => $s->cash_topup_total,
                'noncash_topup_total' => $s->noncash_topup_total,
                'card_fee_cash_total' => $s->card_fee_cash_total,
                'card_fee_noncash_total' => $s->card_fee_noncash_total,
                'computed_expected_cash' => $s->computedExpectedCash(),
                'expected_cash' => $s->expected_cash,
                'actual_cash' => $s->actual_cash,
                'cash_variance' => $s->cash_variance,
                'opened_at_wib' => $s->opened_at->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'closed_at_wib' => $s->closed_at?->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'closed_by_name' => $s->closedBy?->name,
                'notes' => $s->notes,
            ]);

        $openCount = Shift::query()->where('status', 'open')->count();

        return Inertia::render('Shifts/Index', [
            'shifts' => $shifts,
            'openCount' => $openCount,
            'filters' => [
                'status' => (string) $request->query('status', ''),
            ],
        ]);
    }
}
