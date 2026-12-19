<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Services\ShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShiftController extends Controller
{
    public function __construct(private readonly ShiftService $shifts) {}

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
                'device_name' => $s->posDevice?->name ?? 'Web Kasir',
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

        return Inertia::render('Shifts/Index', [
            'shifts' => $shifts,
            'myOpenShift' => $this->shifts->currentOpenForUser($request->user()),
            'filters' => [
                'status' => (string) $request->query('status', ''),
            ],
        ]);
    }

    public function open(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'opening_cash' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $shift = $this->shifts->openShift($request->user(), (int) $validated['opening_cash'], null, $validated['notes'] ?? null);

        return back()->with('success', "Shift {$shift->shift_number} berhasil dibuka.");
    }

    public function close(Request $request, Shift $shift): RedirectResponse
    {
        $validated = $request->validate([
            'actual_cash' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $closed = $this->shifts->closeShift($shift->id, $request->user(), (int) $validated['actual_cash'], $validated['notes'] ?? null);

        return back()->with('success', "Shift {$closed->shift_number} ditutup. Selisih kas: Rp ".number_format((int) $closed->cash_variance, 0, ',', '.'));
    }
}
