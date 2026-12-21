<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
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
                'device_name' => $t->posDevice?->name ?? 'POS',
                'items_summary' => $t->items->map(fn ($i) => "{$i->item_name} x{$i->quantity}")->implode(', ') ?: ($t->notes ?? '-'),
                'is_refunded' => $t->refund !== null,
                'transacted_at_wib' => $t->transacted_at->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s'),
            ]);

        return Inertia::render('Transactions/Index', [
            'transactions' => $transactions,
            'filters' => ['search' => $search, 'type' => $type],
        ]);
    }
}
