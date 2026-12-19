<?php

namespace App\Services;

use App\Enums\LedgerEntryType;
use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use App\Exceptions\DomainException;
use App\Models\Member;
use App\Models\Transaction;
use App\Models\User;

class AdjustmentService
{
    public function __construct(
        private readonly IdempotencyService $idempotency,
        private readonly WalletLedgerService $ledger,
        private readonly RefundService $refunds,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @return array{status: int, body: array<string, mixed>, replayed: bool}
     */
    public function execute(
        string $memberId,
        int $signedAmount,
        string $reason,
        User $approver,
        string $pin,
        ?string $idempotencyKey = null,
    ): array {
        if (! $approver->role->canApproveRefund()) {
            throw new DomainException('FORBIDDEN', 'Hanya Owner atau Supervisor yang dapat melakukan penyesuaian saldo.', 403);
        }

        if ($signedAmount === 0) {
            throw new DomainException('INVALID_AMOUNT', 'Nominal penyesuaian tidak boleh nol.', 422);
        }

        $this->refunds->verifyPinWithRateLimit($approver, $pin);

        return $this->idempotency->run(
            "adjustment:{$approver->id}",
            $idempotencyKey,
            ['member_id' => $memberId, 'signed_amount' => $signedAmount, 'reason' => $reason],
            function () use ($memberId, $signedAmount, $reason, $approver, $idempotencyKey) {
                /** @var Member|null $member */
                $member = Member::query()->with('wallet')->find($memberId);
                if (! $member) {
                    throw new DomainException('MEMBER_NOT_FOUND', 'Member tidak ditemukan.', 404);
                }

                $wallet = $this->ledger->lockWallet($member->wallet->id);

                $tx = Transaction::query()->create([
                    'transaction_number' => CardNormalizer::generateCode('TRX'),
                    'type' => TransactionType::ManualAdjustment,
                    'status' => 'completed',
                    'member_id' => $member->id,
                    'wallet_id' => $wallet->id,
                    'actor_user_id' => $approver->id,
                    'payment_method' => PaymentMethod::System,
                    'total_amount' => abs($signedAmount),
                    'idempotency_key' => $idempotencyKey ? strtolower($idempotencyKey) : null,
                    'notes' => $reason,
                    'transacted_at' => now(),
                ]);

                $entry = $this->ledger->postEntry(
                    $wallet,
                    $tx,
                    LedgerEntryType::ManualAdjustment,
                    $signedAmount,
                    $approver,
                    null,
                    null,
                    $reason,
                    enforceMaxCap: false
                );

                $this->audit->log('wallet.manual_adjustment', 'wallet', $wallet->id, [
                    'transaction_number' => $tx->transaction_number,
                    'signed_amount' => $signedAmount,
                    'reason' => $reason,
                    'balance_before' => $entry->balance_before,
                    'balance_after' => $entry->balance_after,
                ], $approver);

                return [
                    'status' => 201,
                    'resource_id' => $tx->id,
                    'body' => [
                        'data' => [
                            'transaction_number' => $tx->transaction_number,
                            'signed_amount' => $signedAmount,
                            'balance_before' => $entry->balance_before,
                            'balance_after' => $entry->balance_after,
                        ],
                    ],
                ];
            }
        );
    }
}
