<?php

namespace App\Services;

use App\Enums\CardStatus;
use App\Enums\LedgerEntryType;
use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use App\Exceptions\DomainException;
use App\Models\MemberCard;
use App\Models\PosDevice;
use App\Models\Setting;
use App\Models\TicketType;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;

class EntryTransactionService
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
    public function chargeEntry(
        User $operator,
        string $rawCardUid,
        string $ticketTypeId,
        int $quantity = 1,
        ?PosDevice $device = null,
        ?string $idempotencyKey = null,
    ): array {
        if ($quantity < 1 || $quantity > 20) {
            throw new DomainException('INVALID_QUANTITY', 'Jumlah tiket/tap harus antara 1 sampai 20.', 422);
        }

        $uid = CardNormalizer::normalizeUid($rawCardUid);
        $scopeKey = 'entry:'.($device?->id ?? $operator->id);

        return $this->idempotency->run($scopeKey, $idempotencyKey, [
            'uid' => $uid,
            'ticket_type_id' => $ticketTypeId,
            'quantity' => $quantity,
        ], function () use ($operator, $uid, $ticketTypeId, $quantity, $device, $idempotencyKey) {
            /** @var MemberCard|null $card */
            $card = MemberCard::query()->with(['member.wallet'])->where('uid', $uid)->first();
            if (! $card) {
                throw new DomainException('CARD_NOT_FOUND', 'Kartu NFC tidak terdaftar.', 404);
            }

            if ($card->status !== CardStatus::Active) {
                $code = match ($card->status) {
                    CardStatus::Lost => 'CARD_LOST',
                    CardStatus::Replaced => 'CARD_REPLACED',
                    default => 'CARD_BLOCKED',
                };
                throw new DomainException($code, "Kartu dalam status {$card->status->value}.", 422);
            }

            $member = $card->member;
            if ($member->status !== MemberStatus::Active) {
                throw new DomainException('MEMBER_SUSPENDED', "Member dalam status {$member->status->value}.", 422);
            }

            /** @var TicketType|null $ticket */
            $ticket = TicketType::query()->find($ticketTypeId);
            if (! $ticket) {
                throw new DomainException('TICKET_NOT_FOUND', 'Paket / tiket tidak ditemukan.', 404);
            }

            if ($ticket->status !== 'active') {
                throw new DomainException('TICKET_INACTIVE', 'Paket / tiket sedang nonaktif.', 422);
            }

            $now = now();
            $unitPrice = $ticket->effectivePrice($now);
            $guestsPerUnit = $ticket->guests_per_unit;
            $guestCount = $guestsPerUnit * $quantity;
            $totalAmount = $unitPrice * $quantity;
            $wallet = $this->ledger->lockWallet($member->wallet->id);

            $this->enforceDailyLimitsAndAnomalies($card, $totalAmount, $device, $operator);

            $shift = $this->shifts->currentOpenForUser($operator);

            $tx = Transaction::query()->create([
                'transaction_number' => CardNormalizer::generateCode('TRX'),
                'type' => TransactionType::EntryCharge,
                'status' => 'completed',
                'member_id' => $member->id,
                'card_id' => $card->id,
                'wallet_id' => $wallet->id,
                'shift_id' => $shift?->id,
                'pos_device_id' => $device?->id,
                'actor_user_id' => $operator->id,
                'payment_method' => PaymentMethod::Wallet,
                'total_amount' => $totalAmount,
                'idempotency_key' => $idempotencyKey ? strtolower($idempotencyKey) : null,
                'notes' => "{$ticket->name} x{$quantity} ({$guestCount} orang)",
                'transacted_at' => $now,
            ]);

            TransactionItem::query()->create([
                'transaction_id' => $tx->id,
                'ticket_type_id' => $ticket->id,
                'item_name' => $ticket->name,
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'guests_per_unit' => $guestsPerUnit,
                'guest_count' => $guestCount,
                'subtotal' => $totalAmount,
            ]);

            $entry = $this->ledger->postEntry(
                $wallet,
                $tx,
                LedgerEntryType::EntryCharge,
                -$totalAmount,
                $operator,
                $shift,
                $device,
                "{$ticket->name} (x{$quantity} / {$guestCount} orang)"
            );

            return [
                'status' => 201,
                'resource_id' => $tx->id,
                'body' => [
                    'data' => [
                        'transaction' => [
                            'id' => $tx->id,
                            'transaction_number' => $tx->transaction_number,
                            'type' => $tx->type->value,
                            'total_amount' => $tx->total_amount,
                            'transacted_at' => $tx->transacted_at->toIso8601String(),
                            'transacted_at_wib' => $tx->transacted_at->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s').' WIB',
                        ],
                        'item' => [
                            'ticket_type_id' => $ticket->id,
                            'name' => $ticket->name,
                            'unit_price' => $unitPrice,
                            'quantity' => $quantity,
                            'guests_per_unit' => $guestsPerUnit,
                            'guest_count' => $guestCount,
                            'subtotal' => $totalAmount,
                        ],
                        'member' => [
                            'id' => $member->id,
                            'member_code' => $member->member_code,
                            'full_name' => $member->full_name,
                            'masked_phone' => CardNormalizer::maskPhone($member->phone_number),
                        ],
                        'balance_before' => $entry->balance_before,
                        'balance_after' => $entry->balance_after,
                        'operator_name' => $operator->name,
                    ],
                ],
            ];
        });
    }

    private function enforceDailyLimitsAndAnomalies(
        MemberCard $card,
        int $incomingAmount,
        ?PosDevice $device,
        User $operator,
    ): void {
        $settings = Setting::current();
        $wibTodayStartUtc = now()->setTimezone('Asia/Jakarta')->startOfDay()->setTimezone('UTC');

        $todayStats = Transaction::query()
            ->where('card_id', $card->id)
            ->where('type', TransactionType::EntryCharge)
            ->where('status', 'completed')
            ->where('transacted_at', '>=', $wibTodayStartUtc)
            ->selectRaw('COUNT(*) as tx_count, COALESCE(SUM(total_amount), 0) as total_spent')
            ->first();

        $txCount = (int) ($todayStats?->tx_count ?? 0);
        $totalSpent = (int) ($todayStats?->total_spent ?? 0);

        if ($txCount + 1 > $settings->daily_tx_limit_per_card) {
            throw new DomainException(
                'DAILY_LIMIT_EXCEEDED',
                "Batas transaksi harian kartu ({$settings->daily_tx_limit_per_card}x) telah tercapai.",
                422
            );
        }

        if ($totalSpent + $incomingAmount > $settings->daily_spend_limit_per_card) {
            throw new DomainException(
                'DAILY_LIMIT_EXCEEDED',
                'Batas belanja harian kartu telah terlampaui.',
                422
            );
        }

        if ($device) {
            $recentOtherTerminal = Transaction::query()
                ->where('card_id', $card->id)
                ->where('type', TransactionType::EntryCharge)
                ->where('pos_device_id', '!=', $device->id)
                ->where('transacted_at', '>=', now()->subSeconds(10))
                ->exists();

            if ($recentOtherTerminal) {
                $this->audit->log('anomaly.multi_terminal_tap', 'member_card', $card->id, [
                    'uid' => $card->uid,
                    'current_device_id' => $device->id,
                    'window_seconds' => 10,
                ], $operator, $device);
            }
        }
    }
}
