<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\PosDevice;
use App\Services\AdjustmentService;
use App\Services\TopupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function __construct(
        private readonly TopupService $topups,
        private readonly AdjustmentService $adjustments,
    ) {}

    public function show(Member $member): JsonResponse
    {
        $member->load('wallet:id,member_id,currency,balance,last_sequence_no,status,updated_at');

        return response()->json(['data' => $member->wallet]);
    }

    public function ledger(Member $member): JsonResponse
    {
        $wallet = $member->wallet()->firstOrFail();
        $entries = $wallet->ledgerEntries()
            ->with(['actor:id,name', 'posDevice:id,device_code,name', 'transaction:id,transaction_number,type,payment_method'])
            ->paginate(25);

        return response()->json($entries);
    }

    public function topup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'member_id' => ['nullable', 'uuid'],
            'card_uid' => ['nullable', 'string', 'min:4', 'max:32'],
            'amount' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'payment_method' => ['required', 'in:cash,noncash'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var PosDevice|null $device */
        $device = $request->attributes->get('pos_device');

        $result = $this->topups->execute(
            cashier: $request->user(),
            amount: (int) $validated['amount'],
            paymentMethod: PaymentMethod::from($validated['payment_method']),
            memberId: $validated['member_id'] ?? null,
            rawCardUid: $validated['card_uid'] ?? null,
            notes: $validated['notes'] ?? null,
            device: $device,
            idempotencyKey: $request->header('Idempotency-Key'),
        );

        return response()->json($result['body'], $result['status']);
    }

    public function adjust(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'member_id' => ['required', 'uuid'],
            'signed_amount' => ['required', 'integer', 'not_in:0'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
            'pin' => ['required', 'string', 'min:4', 'max:12'],
        ]);

        $result = $this->adjustments->execute(
            memberId: $validated['member_id'],
            signedAmount: (int) $validated['signed_amount'],
            reason: $validated['reason'],
            approver: $request->user(),
            pin: $validated['pin'],
            idempotencyKey: $request->header('Idempotency-Key'),
        );

        return response()->json($result['body'], $result['status']);
    }
}
