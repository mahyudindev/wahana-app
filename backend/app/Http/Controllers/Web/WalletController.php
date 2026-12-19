<?php

namespace App\Http\Controllers\Web;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Setting;
use App\Models\Wallet;
use App\Models\WalletLedger;
use App\Services\AdjustmentService;
use App\Services\ReconciliationService;
use App\Services\ShiftService;
use App\Services\TopupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class WalletController extends Controller
{
    public function __construct(
        private readonly TopupService $topups,
        private readonly AdjustmentService $adjustments,
        private readonly ShiftService $shifts,
        private readonly ReconciliationService $reconciliation,
    ) {}

    public function index(Request $request): Response
    {
        $summary = Wallet::query()
            ->selectRaw('COUNT(*) as total_wallets, COALESCE(SUM(balance), 0) as total_liability, COUNT(*) FILTER (WHERE status = ?) as frozen_count', ['frozen'])
            ->first();

        $members = Member::query()
            ->with(['wallet:id,member_id,balance,status', 'activeCard:id,member_id,uid'])
            ->where('status', 'active')
            ->orderBy('full_name')
            ->limit(100)
            ->get()
            ->map(fn (Member $m) => [
                'id' => $m->id,
                'member_code' => $m->member_code,
                'full_name' => $m->full_name,
                'phone_number' => $m->phone_number,
                'active_card_uid' => $m->activeCard?->uid,
                'balance' => $m->wallet?->balance ?? 0,
            ]);

        $recentLedger = WalletLedger::query()
            ->with(['member:id,member_code,full_name', 'transaction:id,transaction_number', 'actor:id,name'])
            ->orderByDesc('created_at')
            ->limit(30)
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
                'total_liability' => (int) ($summary->total_liability ?? 0),
                'frozen_count' => (int) ($summary->frozen_count ?? 0),
            ],
            'members' => $members,
            'recentLedger' => $recentLedger,
            'myOpenShift' => $this->shifts->currentOpenForUser($request->user()),
            'allowNoncash' => Setting::current()->allow_manual_noncash_topup,
        ]);
    }

    public function topup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'member_id' => ['nullable', 'uuid'],
            'card_uid' => ['nullable', 'string', 'max:32'],
            'amount' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'payment_method' => ['required', 'in:cash,noncash'],
            'notes' => ['nullable', 'string', 'max:255'],
            'idempotency_key' => ['nullable', 'uuid'],
        ]);

        $res = $this->topups->execute(
            cashier: $request->user(),
            amount: (int) $validated['amount'],
            paymentMethod: PaymentMethod::from($validated['payment_method']),
            memberId: ($validated['member_id'] ?? null) ?: null,
            rawCardUid: ($validated['card_uid'] ?? null) ?: null,
            notes: $validated['notes'] ?? null,
            device: null,
            idempotencyKey: $validated['idempotency_key'] ?? (string) Str::uuid7(),
        );

        $data = $res['body']['data'];
        $bal = number_format((int) $data['balance_after'], 0, ',', '.');

        return back()->with('success', "Top-up {$data['transaction']['transaction_number']} berhasil. Saldo baru: Rp {$bal}.");
    }

    public function adjust(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'member_id' => ['required', 'uuid'],
            'signed_amount' => ['required', 'integer', 'not_in:0'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
            'pin' => ['required', 'string', 'min:4', 'max:12'],
            'idempotency_key' => ['nullable', 'uuid'],
        ]);

        $res = $this->adjustments->execute(
            memberId: $validated['member_id'],
            signedAmount: (int) $validated['signed_amount'],
            reason: $validated['reason'],
            approver: $request->user(),
            pin: $validated['pin'],
            idempotencyKey: $validated['idempotency_key'] ?? (string) Str::uuid7(),
        );

        $bal = number_format((int) $res['body']['data']['balance_after'], 0, ',', '.');

        return back()->with('success', "Penyesuaian saldo berhasil. Saldo baru: Rp {$bal}.");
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
