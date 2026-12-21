<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Models\Wallet;
use App\Models\WalletLedger;
use App\Services\ReconciliationService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class WalletController extends Controller
{
    public function __construct(
        private readonly ReconciliationService $reconciliation,
    ) {}

    public function index(): Response
    {
        $summary = Wallet::query()
            ->selectRaw('COUNT(*) as total_wallets, COALESCE(SUM(balance), 0) as total_liability, COUNT(*) FILTER (WHERE status = ?) as frozen_count, COUNT(*) FILTER (WHERE balance > 0) as funded_count', ['frozen'])
            ->first();

        $openShiftsCount = Shift::query()->where('status', 'open')->count();

        $recentLedger = WalletLedger::query()
            ->with(['member:id,member_code,full_name', 'transaction:id,transaction_number', 'actor:id,name'])
            ->orderByDesc('created_at')
            ->limit(40)
            ->get()
            ->map(fn (WalletLedger $e) => [
                'id' => $e->id,
                'sequence_no' => $e->sequence_no,
                'entry_type' => $e->entry_type->value,
                'signed_amount' => $e->signed_amount,
                'balance_before' => $e->balance_before,
                'balance_after' => $e->balance_after,
                'member_name' => $e->member->full_name,
                'member_code' => $e->member->member_code,
                'transaction_number' => $e->transaction->transaction_number,
                'actor_name' => $e->actor->name,
                'notes' => $e->notes,
                'created_at_wib' => $e->created_at->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s'),
            ]);

        return Inertia::render('Wallet/Index', [
            'summary' => [
                'total_wallets' => (int) ($summary->total_wallets ?? 0),
                'funded_wallets' => (int) ($summary->funded_count ?? 0),
                'total_liability' => (int) ($summary->total_liability ?? 0),
                'frozen_count' => (int) ($summary->frozen_count ?? 0),
            ],
            'openShiftsCount' => $openShiftsCount,
            'recentLedger' => $recentLedger,
        ]);
    }

    public function reconcile(): RedirectResponse
    {
        $result = $this->reconciliation->run(false);

        if ($result['ok']) {
            return back()->with('success', 'Rekonsiliasi ledger PostgreSQL 100% cocok (0 selisih).');
        }

        return back()->with('error', 'Ditemukan ketidaksesuaian saldo pada ledger!');
    }
}
