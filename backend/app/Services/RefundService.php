<?php

namespace App\Services;

use App\Enums\LedgerEntryType;
use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use App\Exceptions\DomainException;
use App\Models\PosDevice;
use App\Models\Refund;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class RefundService
{
    public function __construct(
        private readonly IdempotencyService $idempotency,
        private readonly WalletLedgerService $ledger,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @return array{status: int, body: array<string, mixed>, replayed: bool}
     */
    public function execute(
        string $originalTransactionId,
        User $approver,
        string $supervisorPin,
        string $reason,
        string $refundType = 'REFUND',
        ?PosDevice $device = null,
        ?string $idempotencyKey = null,
    ): array {
        if (! $approver->role->canApproveRefund()) {
            throw new DomainException('FORBIDDEN', 'Hanya Supervisor atau Owner yang dapat menyetujui refund.', 403);
        }

        $this->verifyPinWithRateLimit($approver, $supervisorPin);

        $entryType = $refundType === 'REVERSAL' ? LedgerEntryType::Reversal : LedgerEntryType::Refund;
        $txType = $refundType === 'REVERSAL' ? TransactionType::Reversal : TransactionType::Refund;

        return $this->idempotency->run(
            "refund:{$approver->id}",
            $idempotencyKey,
            ['original_transaction_id' => $originalTransactionId, 'refund_type' => $refundType],
            function () use ($originalTransactionId, $approver, $reason, $refundType, $entryType, $txType, $device, $idempotencyKey) {
                /** @var Transaction|null $original */
                $original = Transaction::query()
                    ->whereKey($originalTransactionId)
                    ->lockForUpdate()
                    ->first();

                if (! $original) {
                    throw new DomainException('TRANSACTION_NOT_FOUND', 'Transaksi asal tidak ditemukan.', 404);
                }

                if ($original->type !== TransactionType::EntryCharge) {
                    throw new DomainException(
                        'UNSUPPORTED_REFUND_TYPE',
                        'Hanya transaksi tiket masuk (ENTRY_CHARGE) yang dapat di-refund/reversal ke saldo wallet.',
                        422
                    );
                }

                if (Refund::query()->where('original_transaction_id', $original->id)->exists()) {
                    throw new DomainException('ALREADY_REFUNDED', 'Transaksi ini sudah pernah di-refund/reversal.', 422);
                }

                $wallet = $this->ledger->lockWallet($original->wallet_id);

                $compTx = Transaction::query()->create([
                    'transaction_number' => CardNormalizer::generateCode('TRX'),
                    'type' => $txType,
                    'status' => 'completed',
                    'member_id' => $original->member_id,
                    'card_id' => $original->card_id,
                    'wallet_id' => $wallet->id,
                    'shift_id' => $original->shift_id,
                    'pos_device_id' => $device?->id,
                    'actor_user_id' => $approver->id,
                    'payment_method' => PaymentMethod::Wallet,
                    'total_amount' => $original->total_amount,
                    'reference_transaction_id' => $original->id,
                    'idempotency_key' => $idempotencyKey ? strtolower($idempotencyKey) : null,
                    'notes' => $reason,
                    'transacted_at' => now(),
                ]);

                $entry = $this->ledger->postEntry(
                    $wallet,
                    $compTx,
                    $entryType,
                    $original->total_amount,
                    $approver,
                    null,
                    $device,
                    "Refund {$original->transaction_number}: {$reason}",
                    enforceMaxCap: false
                );

                $refund = Refund::query()->create([
                    'original_transaction_id' => $original->id,
                    'compensating_transaction_id' => $compTx->id,
                    'refund_type' => $refundType,
                    'amount' => $original->total_amount,
                    'reason' => $reason,
                    'requested_by' => $approver->id,
                    'approved_by' => $approver->id,
                    'created_at' => now(),
                ]);

                $this->audit->log('transaction.refunded', 'refund', $refund->id, [
                    'original_transaction_id' => $original->id,
                    'original_transaction_number' => $original->transaction_number,
                    'compensating_transaction_number' => $compTx->transaction_number,
                    'amount' => $original->total_amount,
                    'reason' => $reason,
                ], $approver, $device);

                return [
                    'status' => 201,
                    'resource_id' => $refund->id,
                    'body' => [
                        'data' => [
                            'refund_id' => $refund->id,
                            'transaction_number' => $compTx->transaction_number,
                            'original_transaction_number' => $original->transaction_number,
                            'amount' => $original->total_amount,
                            'balance_after' => $entry->balance_after,
                        ],
                    ],
                ];
            }
        );
    }

    public function verifyPinWithRateLimit(User $user, string $pin): void
    {
        $cacheKey = "pin_attempts:{$user->id}";
        $attempts = (int) Cache::get($cacheKey, 0);

        if ($attempts >= 5) {
            throw new DomainException(
                'RATE_LIMITED',
                'Terlalu banyak percobaan PIN salah. Tunggu 5 menit sebelum mencoba lagi.',
                429
            );
        }

        if (! $user->pin_hash || ! Hash::check($pin, $user->pin_hash)) {
            Cache::put($cacheKey, $attempts + 1, now()->addMinutes(5));
            $this->audit->log('security.invalid_pin', 'user', $user->id, ['attempts' => $attempts + 1], $user);

            throw new DomainException('INVALID_SUPERVISOR_PIN', 'PIN otorisasi Supervisor/Owner tidak valid.', 403);
        }

        Cache::forget($cacheKey);
    }
}
