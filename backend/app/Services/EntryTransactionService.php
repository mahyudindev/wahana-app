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
use App\Models\TicketType;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;

class EntryTransactionService
{
    public const LOYALTY_STAMPS_REQUIRED = 10;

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
        ?string $rawCardUid,
        string $ticketTypeId,
        int $quantity = 1,
        ?PosDevice $device = null,
        ?string $idempotencyKey = null,
        string $paymentMethod = 'wallet',
        bool $redeemFree = false,
    ): array {
        if ($quantity < 1 || $quantity > 20) {
            throw new DomainException('INVALID_QUANTITY', 'Jumlah tiket/tap harus antara 1 sampai 20.', 422);
        }

        $isWalkIn = ! $redeemFree && in_array($paymentMethod, ['cash', 'noncash'], true) && ! $rawCardUid;
        $uid = $rawCardUid ? CardNormalizer::normalizeUid($rawCardUid) : null;

        if (! $isWalkIn && ! $uid) {
            throw new DomainException('CARD_REQUIRED', 'Kartu NFC member wajib ditempel untuk pembayaran saldo / klaim gratis.', 422);
        }

        $scopeKey = 'entry:'.($device?->id ?? $operator->id);

        return $this->idempotency->run($scopeKey, $idempotencyKey, [
            'uid' => $uid,
            'ticket_type_id' => $ticketTypeId,
            'quantity' => $redeemFree ? 1 : $quantity,
            'payment_method' => $redeemFree ? 'loyalty' : $paymentMethod,
            'redeem_free' => $redeemFree,
        ], function () use ($operator, $uid, $ticketTypeId, $quantity, $device, $idempotencyKey, $paymentMethod, $redeemFree, $isWalkIn) {
            /** @var TicketType|null $ticket */
            $ticket = TicketType::query()->find($ticketTypeId);
            if (! $ticket) {
                throw new DomainException('TICKET_NOT_FOUND', 'Paket / tiket tidak ditemukan.', 404);
            }
            if ($ticket->status !== 'active') {
                throw new DomainException('TICKET_INACTIVE', 'Paket / tiket sedang nonaktif.', 422);
            }

            $now = now();
            $shift = $this->shifts->currentOpenForUser($operator);

            if ($isWalkIn) {
                return $this->processWalkIn($operator, $ticket, $quantity, $paymentMethod, $shift, $device, $idempotencyKey, $now);
            }

            return $this->processMemberEntry($operator, $uid, $ticket, $quantity, $paymentMethod, $redeemFree, $shift, $device, $idempotencyKey, $now);
        });
    }

    /**
     * @return array{status: int, resource_id: string, body: array<string, mixed>}
     */
    private function processWalkIn(
        User $operator,
        TicketType $ticket,
        int $quantity,
        string $paymentMethod,
        mixed $shift,
        ?PosDevice $device,
        ?string $idempotencyKey,
        mixed $now,
    ): array {
        $unitPrice = $ticket->effectivePrice($now);
        $guestsPerUnit = $ticket->guests_per_unit;
        $guestCount = $guestsPerUnit * $quantity;
        $totalAmount = $unitPrice * $quantity;
        $pm = $paymentMethod === 'noncash' ? PaymentMethod::NonCash : PaymentMethod::Cash;

        $tx = Transaction::query()->create([
            'transaction_number' => CardNormalizer::generateCode('TRX'),
            'type' => TransactionType::EntryCharge,
            'status' => 'completed',
            'member_id' => null,
            'card_id' => null,
            'wallet_id' => null,
            'shift_id' => $shift?->id,
            'pos_device_id' => $device?->id,
            'actor_user_id' => $operator->id,
            'payment_method' => $pm,
            'total_amount' => $totalAmount,
            'is_loyalty_free' => false,
            'idempotency_key' => $idempotencyKey ? strtolower($idempotencyKey) : null,
            'notes' => "Walk-in {$ticket->name} x{$quantity} ({$guestCount} orang)",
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

        return [
            'status' => 201,
            'resource_id' => $tx->id,
            'body' => [
                'data' => [
                    'transaction' => [
                        'id' => $tx->id,
                        'transaction_number' => $tx->transaction_number,
                        'type' => $tx->type->value,
                        'payment_method' => $pm->value,
                        'total_amount' => $tx->total_amount,
                        'is_loyalty_free' => false,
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
                        'id' => null,
                        'member_code' => 'UMUM',
                        'full_name' => 'Tamu Umum (Non-Member)',
                        'masked_phone' => '-',
                    ],
                    'balance_before' => 0,
                    'balance_after' => 0,
                    'operator_name' => $operator->name,
                ],
            ],
        ];
    }

    /**
     * @return array{status: int, resource_id: string, body: array<string, mixed>}
     */
    private function processMemberEntry(
        User $operator,
        string $uid,
        TicketType $ticket,
        int $quantity,
        string $paymentMethod,
        bool $redeemFree,
        mixed $shift,
        ?PosDevice $device,
        ?string $idempotencyKey,
        mixed $now,
    ): array {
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

        /** @var Member $member */
        $member = Member::query()->whereKey($card->member_id)->lockForUpdate()->firstOrFail();
        if ($member->status !== MemberStatus::Active) {
            throw new DomainException('MEMBER_SUSPENDED', "Member dalam status {$member->status->value}.", 422);
        }

        $effectiveQty = $redeemFree ? 1 : $quantity;
        $guestsPerUnit = $ticket->guests_per_unit;
        $guestCount = $guestsPerUnit * $effectiveQty;
        $unitPrice = $redeemFree ? 0 : $ticket->effectivePrice($now);
        $totalAmount = $redeemFree ? 0 : ($unitPrice * $effectiveQty);
        $wallet = $this->ledger->lockWallet($card->member->wallet->id);

        if ($redeemFree) {
            if ($member->loyalty_free_tickets < 1) {
                throw new DomainException('NO_FREE_TICKET', 'Member belum memiliki kuota tiket gratis (promo 10x gratis 1x).', 422);
            }
            $member->decrement('loyalty_free_tickets', 1);
            $member->refresh();
        } else {
            $this->enforceDailyLimitsAndAnomalies($card, $totalAmount, $device, $operator);
        }

        $pm = match (true) {
            $redeemFree => PaymentMethod::Loyalty,
            $paymentMethod === 'cash' => PaymentMethod::Cash,
            $paymentMethod === 'noncash' => PaymentMethod::NonCash,
            default => PaymentMethod::Wallet,
        };
        $useWallet = $pm === PaymentMethod::Wallet;
        $tx = Transaction::query()->create([
            'transaction_number' => CardNormalizer::generateCode('TRX'),
            'type' => TransactionType::EntryCharge,
            'status' => 'completed',
            'member_id' => $member->id,
            'card_id' => $card->id,
            'wallet_id' => $useWallet ? $wallet->id : null,
            'shift_id' => $shift?->id,
            'pos_device_id' => $device?->id,
            'actor_user_id' => $operator->id,
            'payment_method' => $pm,
            'total_amount' => $totalAmount,
            'is_loyalty_free' => $redeemFree,
            'idempotency_key' => $idempotencyKey ? strtolower($idempotencyKey) : null,
            'notes' => $redeemFree
                ? "Redeem Promo 10x Gratis 1x: {$ticket->name} ({$guestCount} orang)"
                : "{$ticket->name} x{$effectiveQty} ({$guestCount} orang)",
            'transacted_at' => $now,
        ]);

        TransactionItem::query()->create([
            'transaction_id' => $tx->id,
            'ticket_type_id' => $ticket->id,
            'item_name' => $ticket->name,
            'unit_price' => $unitPrice,
            'quantity' => $effectiveQty,
            'guests_per_unit' => $guestsPerUnit,
            'guest_count' => $guestCount,
            'subtotal' => $totalAmount,
        ]);

        $balanceBefore = $wallet->balance;
        $balanceAfter = $wallet->balance;

        if (! $redeemFree) {
            if ($useWallet) {
                $entry = $this->ledger->postEntry(
                    $wallet,
                    $tx,
                    LedgerEntryType::EntryCharge,
                    -$totalAmount,
                    $operator,
                    $shift,
                    $device,
                    "{$ticket->name} (x{$effectiveQty} / {$guestCount} orang)"
                );
                $balanceBefore = $entry->balance_before;
                $balanceAfter = $entry->balance_after;
            }

            // Loyalty stamp progression: every 10 paid member entries grants 1 free ticket
            $totalStamps = (int) $member->loyalty_stamp_count + $effectiveQty;
            $earnedFree = intdiv($totalStamps, self::LOYALTY_STAMPS_REQUIRED);
            $member->update([
                'loyalty_stamp_count' => $totalStamps % self::LOYALTY_STAMPS_REQUIRED,
                'loyalty_free_tickets' => (int) $member->loyalty_free_tickets + $earnedFree,
            ]);
            $member->refresh();
        }

        return [
            'status' => 201,
            'resource_id' => $tx->id,
            'body' => [
                'data' => [
                    'transaction' => [
                        'id' => $tx->id,
                        'transaction_number' => $tx->transaction_number,
                        'type' => $tx->type->value,
                        'payment_method' => $pm->value,
                        'total_amount' => $tx->total_amount,
                        'is_loyalty_free' => $redeemFree,
                        'transacted_at' => $tx->transacted_at->toIso8601String(),
                        'transacted_at_wib' => $tx->transacted_at->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s').' WIB',
                    ],
                    'item' => [
                        'ticket_type_id' => $ticket->id,
                        'name' => $ticket->name,
                        'unit_price' => $unitPrice,
                        'quantity' => $effectiveQty,
                        'guests_per_unit' => $guestsPerUnit,
                        'guest_count' => $guestCount,
                        'subtotal' => $totalAmount,
                    ],
                    'member' => [
                        'id' => $member->id,
                        'member_code' => $member->member_code,
                        'full_name' => $member->full_name,
                        'masked_phone' => CardNormalizer::maskPhone($member->phone_number),
                        'loyalty_stamp_count' => (int) $member->loyalty_stamp_count,
                        'loyalty_free_tickets' => (int) $member->loyalty_free_tickets,
                    ],
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'operator_name' => $operator->name,
                ],
            ],
        ];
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
            ->where('is_loyalty_free', false)
            ->where('transacted_at', '>=', $wibTodayStartUtc)
            ->selectRaw('COUNT(*) as tx_count, COALESCE(SUM(total_amount), 0) as total_spent')
            ->first();

        $txCount = (int) ($todayStats?->tx_count ?? 0);
        $totalSpent = (int) ($todayStats?->total_spent ?? 0);

        if ($txCount + 1 > $settings->daily_tx_limit_per_card) {
            throw new DomainException('DAILY_LIMIT_EXCEEDED', "Batas transaksi harian kartu ({$settings->daily_tx_limit_per_card}x) telah tercapai.", 422);
        }
        if ($totalSpent + $incomingAmount > $settings->daily_spend_limit_per_card) {
            throw new DomainException('DAILY_LIMIT_EXCEEDED', 'Batas belanja harian kartu telah terlampaui.', 422);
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
