<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\RefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function __construct(private readonly RefundService $refunds) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $type = (string) $request->query('type', '');

        $transactions = Transaction::query()
            ->with([
                'member:id,member_code,full_name',
                'actor:id,name,role',
                'posDevice:id,device_code,name',
                'items:id,transaction_id,item_name,unit_price,quantity,subtotal',
                'refund:id,original_transaction_id,refund_type,amount,reason',
            ])
            ->when($type !== '', fn ($q) => $q->where('type', $type))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('transaction_number', 'ilike', "%{$search}%")
                        ->orWhereHas('member', fn ($m) => $m->where('full_name', 'ilike', "%{$search}%")->orWhere('member_code', 'ilike', "%{$search}%"));
                });
            })
            ->orderByDesc('transacted_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Transaction $t) => [
                'id' => $t->id,
                'transaction_number' => $t->transaction_number,
                'type' => $t->type->value,
                'payment_method' => $t->payment_method->value,
                'total_amount' => $t->total_amount,
                'member_name' => $t->member?->full_name ?? '-',
                'member_code' => $t->member?->member_code,
                'staff_name' => $t->actor->name,
                'device_name' => $t->posDevice?->name ?? 'Web',
                'items_summary' => $t->items->map(fn ($i) => "{$i->item_name} x{$i->quantity}")->implode(', ') ?: ($t->notes ?? '-'),
                'is_refunded' => $t->refund !== null,
                'can_refund' => $t->type->value === 'PLAY_CHARGE' && $t->refund === null,
                'transacted_at_wib' => $t->transacted_at->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s'),
            ]);

        return Inertia::render('Transactions/Index', [
            'transactions' => $transactions,
            'filters' => ['search' => $search, 'type' => $type],
        ]);
    }

    public function refund(Request $request, Transaction $transaction): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'pin' => ['required', 'string', 'min:4', 'max:12'],
            'refund_type' => ['nullable', 'in:REFUND,REVERSAL'],
            'idempotency_key' => ['nullable', 'uuid'],
        ]);

        $res = $this->refunds->execute(
            originalTransactionId: $transaction->id,
            approver: $request->user(),
            supervisorPin: $validated['pin'],
            reason: $validated['reason'],
            refundType: $validated['refund_type'] ?? 'REFUND',
            device: null,
            idempotencyKey: $validated['idempotency_key'] ?? (string) Str::uuid7(),
        );

        $txNum = $res['body']['data']['transaction_number'];

        return back()->with('success', "Refund berhasil diposting ({$txNum}). Saldo member telah dikembalikan.");
    }
}
