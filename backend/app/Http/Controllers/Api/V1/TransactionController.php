<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Models\PosDevice;
use App\Models\Transaction;
use App\Services\EntryTransactionService;
use App\Services\RefundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function __construct(
        private readonly EntryTransactionService $entryService,
        private readonly RefundService $refundService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $tx = Transaction::query()
            ->with([
                'member:id,member_code,full_name,phone_number',
                'actor:id,name,role',
                'posDevice:id,device_code,name',
                'items:id,transaction_id,ticket_type_id,item_name,unit_price,quantity,guests_per_unit,guest_count,subtotal',
                'refund:id,original_transaction_id,refund_type,amount,reason,created_at',
            ])
            ->when($request->query('type'), fn ($q, $type) => $q->where('type', $type))
            ->when($request->query('member_id'), fn ($q, $id) => $q->where('member_id', $id))
            ->when($request->query('search'), fn ($q, $search) => $q->where('transaction_number', 'ilike', "%{$search}%"))
            ->orderByDesc('transacted_at')
            ->paginate(25);

        return response()->json($tx);
    }

    public function show(Transaction $transaction): JsonResponse
    {
        $transaction->load([
            'member:id,member_code,full_name,phone_number',
            'actor:id,name,role',
            'posDevice:id,device_code,name',
            'items',
            'ledgerEntries',
            'refund',
        ]);

        return response()->json(['data' => $transaction]);
    }

    public function byIdempotencyKey(string $key): JsonResponse
    {
        $tx = Transaction::query()
            ->with(['member:id,member_code,full_name', 'items', 'ledgerEntries'])
            ->where('idempotency_key', strtolower($key))
            ->first();

        if (! $tx) {
            throw new DomainException('TRANSACTION_NOT_FOUND', 'Transaksi dengan key tersebut belum ditemukan.', 404);
        }

        return response()->json(['data' => $tx]);
    }

    public function entry(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'card_uid' => ['nullable', 'string', 'min:4', 'max:32'],
            'ticket_type_id' => ['required', 'uuid'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
            'payment_method' => ['nullable', 'in:wallet,cash,noncash'],
            'redeem_free' => ['nullable', 'boolean'],
        ]);

        /** @var PosDevice|null $device */
        $device = $request->attributes->get('pos_device');

        $result = $this->entryService->chargeEntry(
            operator: $request->user(),
            rawCardUid: $validated['card_uid'] ?? null,
            ticketTypeId: $validated['ticket_type_id'],
            quantity: (int) ($validated['quantity'] ?? 1),
            device: $device,
            idempotencyKey: $request->header('Idempotency-Key'),
            paymentMethod: $validated['payment_method'] ?? 'wallet',
            redeemFree: (bool) ($validated['redeem_free'] ?? false),
        );

        return response()->json($result['body'], $result['status']);
    }

    public function refund(Request $request, Transaction $transaction): JsonResponse
    {
        return $this->handleRefundOrReversal($request, $transaction, 'REFUND');
    }

    public function reverse(Request $request, Transaction $transaction): JsonResponse
    {
        return $this->handleRefundOrReversal($request, $transaction, 'REVERSAL');
    }

    private function handleRefundOrReversal(Request $request, Transaction $transaction, string $refundType): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'pin' => ['required', 'string', 'min:4', 'max:12'],
        ]);

        /** @var PosDevice|null $device */
        $device = $request->attributes->get('pos_device');

        $result = $this->refundService->execute(
            originalTransactionId: $transaction->id,
            approver: $request->user(),
            supervisorPin: $validated['pin'],
            reason: $validated['reason'],
            refundType: $refundType,
            device: $device,
            idempotencyKey: $request->header('Idempotency-Key'),
        );

        return response()->json($result['body'], $result['status']);
    }
}
