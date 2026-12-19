<?php

namespace App\Services;

use App\Enums\CardStatus;
use App\Enums\LedgerEntryType;
use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use App\Exceptions\DomainException;
use App\Models\Member;
use App\Models\MemberCard;
use App\Models\PosDevice;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\User;

class TopupService
{
    public function __construct(
        private readonly IdempotencyService $idempotency,
        private readonly WalletLedgerService $ledger,
        private readonly ShiftService $shifts,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @return array{status: int, body: array<string, mixed>, replayed: bool}
     */
    public function execute(
        User $cashier,
        int $amount,
        PaymentMethod $paymentMethod,
        ?string $memberId = null,
        ?string $rawCardUid = null,
        ?string $notes = null,
        ?PosDevice $device = null,
        ?string $idempotencyKey = null,
    ): array {
        if ($amount < 1000) {
            throw new DomainException('INVALID_TOPUP_AMOUNT', 'Minimal nominal top-up adalah Rp 1.000.', 422);
        }

        if (! in_array($paymentMethod, [PaymentMethod::Cash, PaymentMethod::NonCash], true)) {
            throw new DomainException('INVALID_PAYMENT_METHOD', 'Metode pembayaran top-up harus tunai atau non-tunai.', 422);
        }

        $uid = $rawCardUid ? CardNormalizer::normalizeUid($rawCardUid) : null;
        if (! $memberId && ! $uid) {
            throw new DomainException('MEMBER_OR_CARD_REQUIRED', 'Member ID atau UID kartu wajib diisi.', 422);
        }

        $scopeKey = 'topup:'.($device?->id ?? $cashier->id);

        return $this->idempotency->run($scopeKey, $idempotencyKey, [
            'member_id' => $memberId,
            'uid' => $uid,
            'amount' => $amount,
            'payment_method' => $paymentMethod->value,
        ], function () use ($cashier, $amount, $paymentMethod, $memberId, $uid, $notes, $device, $idempotencyKey) {
            $settings = Setting::current();
            if ($paymentMethod === PaymentMethod::NonCash && ! $settings->allow_manual_noncash_topup) {
                throw new DomainException('NONCASH_DISABLED', 'Pencatatan top-up non-tunai manual sedang dinonaktifkan.', 422);
            }

            $openShift = $this->shifts->requireOpenShift($cashier, $device);
            /** @var Shift $shift */
            $shift = Shift::query()->whereKey($openShift->id)->lockForUpdate()->firstOrFail();

            $card = null;
            if ($uid) {
                $card = MemberCard::query()->where('uid', $uid)->first();
                if (! $card) {
                    throw new DomainException('CARD_NOT_FOUND', 'Kartu NFC tidak terdaftar.', 404);
                }
                if ($card->status !== CardStatus::Active) {
                    throw new DomainException('CARD_BLOCKED', 'Kartu tidak aktif dan tidak dapat di-top-up.', 422);
                }
                $memberId = $card->member_id;
            }

            /** @var Member|null $member */
            $member = Member::query()->with(['wallet', 'activeCard'])->find($memberId);
            if (! $member) {
                throw new DomainException('MEMBER_NOT_FOUND', 'Member tidak ditemukan.', 404);
            }

            if ($member->status !== MemberStatus::Active) {
                throw new DomainException('MEMBER_SUSPENDED', 'Member sedang tidak aktif.', 422);
            }

            $card ??= $member->activeCard;
            $wallet = $this->ledger->lockWallet($member->wallet->id);

            $tx = Transaction::query()->create([
                'transaction_number' => CardNormalizer::generateCode('TRX'),
                'type' => TransactionType::Topup,
                'status' => 'completed',
                'member_id' => $member->id,
                'card_id' => $card?->id,
                'wallet_id' => $wallet->id,
                'shift_id' => $shift->id,
                'pos_device_id' => $device?->id,
                'actor_user_id' => $cashier->id,
                'payment_method' => $paymentMethod,
                'total_amount' => $amount,
                'idempotency_key' => $idempotencyKey ? strtolower($idempotencyKey) : null,
                'notes' => $notes,
                'transacted_at' => now(),
            ]);

            $entry = $this->ledger->postEntry(
                $wallet,
                $tx,
                LedgerEntryType::Topup,
                $amount,
                $cashier,
                $shift,
                $device,
                $notes
            );

            $shiftCol = $paymentMethod === PaymentMethod::Cash ? 'cash_topup_total' : 'noncash_topup_total';
            $shift->increment($shiftCol, $amount);

            $this->audit->log('wallet.topup', 'transaction', $tx->id, [
                'transaction_number' => $tx->transaction_number,
                'member_id' => $member->id,
                'amount' => $amount,
                'payment_method' => $paymentMethod->value,
                'balance_after' => $entry->balance_after,
            ], $cashier, $device);

            return [
                'status' => 201,
                'resource_id' => $tx->id,
                'body' => [
                    'data' => [
                        'transaction' => [
                            'id' => $tx->id,
                            'transaction_number' => $tx->transaction_number,
                            'type' => $tx->type->value,
                            'payment_method' => $tx->payment_method->value,
                            'total_amount' => $tx->total_amount,
                            'transacted_at' => $tx->transacted_at->toIso8601String(),
                            'transacted_at_wib' => $tx->transacted_at->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s').' WIB',
                        ],
                        'member' => [
                            'id' => $member->id,
                            'member_code' => $member->member_code,
                            'full_name' => $member->full_name,
                            'masked_phone' => CardNormalizer::maskPhone($member->phone_number),
                        ],
                        'balance_before' => $entry->balance_before,
                        'balance_after' => $entry->balance_after,
                        'cashier_name' => $cashier->name,
                        'shift_number' => $shift->shift_number,
                    ],
                ],
            ];
        });
    }
}
