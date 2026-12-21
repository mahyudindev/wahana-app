<?php

namespace App\Services;

use App\Enums\CardStatus;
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
use App\Models\Wallet;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class MemberCardService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly ShiftService $shifts,
        private readonly IdempotencyService $idempotency,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function registerMemberWithCard(
        array $data,
        User $actor,
        ?PosDevice $device = null,
        ?string $idempotencyKey = null,
    ): array {
        $uid = CardNormalizer::normalizeUid((string) $data['card_uid']);
        $phone = CardNormalizer::normalizePhone((string) $data['phone_number']);
        $fullName = trim((string) $data['full_name']);
        $paymentMethod = PaymentMethod::tryFrom((string) ($data['payment_method'] ?? 'cash')) ?? PaymentMethod::Cash;

        $execute = function () use ($data, $uid, $phone, $fullName, $paymentMethod, $actor, $device) {
            return DB::transaction(function () use ($data, $uid, $phone, $fullName, $paymentMethod, $actor, $device) {
                $settings = Setting::current();
                $cardFee = $settings->card_issuance_fee;
                $shift = null;

                if ($cardFee > 0) {
                    $openShift = $this->shifts->requireOpenShift($actor, $device);
                    $shift = Shift::query()->whereKey($openShift->id)->lockForUpdate()->firstOrFail();
                } else {
                    $openShift = $this->shifts->currentOpenForUser($actor);
                    if ($openShift) {
                        $shift = Shift::query()->whereKey($openShift->id)->lockForUpdate()->first();
                    }
                }

                if (MemberCard::query()->where('uid', $uid)->exists()) {
                    throw new DomainException(
                        'CARD_UID_ALREADY_REGISTERED',
                        'UID kartu NFC ini sudah terdaftar di sistem.',
                        409
                    );
                }

                $member = Member::query()->create([
                    'member_code' => CardNormalizer::generateCode('MBR'),
                    'full_name' => $fullName,
                    'phone_number' => $phone,
                    'date_of_birth' => $data['date_of_birth'] ?? null,
                    'gender' => $data['gender'] ?? null,
                    'status' => MemberStatus::Active,
                    'notes' => $data['notes'] ?? null,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);

                $wallet = Wallet::query()->create([
                    'member_id' => $member->id,
                    'currency' => 'IDR',
                    'balance' => 0,
                    'last_sequence_no' => 0,
                    'status' => 'active',
                ]);

                $card = MemberCard::query()->create([
                    'uid' => $uid,
                    'member_id' => $member->id,
                    'status' => CardStatus::Active,
                    'issued_at' => now(),
                    'created_by' => $actor->id,
                ]);

                $feeTx = null;
                if ($cardFee > 0) {
                    $feeTx = Transaction::query()->create([
                        'transaction_number' => CardNormalizer::generateCode('TRX'),
                        'type' => TransactionType::CardIssuance,
                        'status' => 'completed',
                        'member_id' => $member->id,
                        'card_id' => $card->id,
                        'wallet_id' => $wallet->id,
                        'shift_id' => $shift?->id,
                        'pos_device_id' => $device?->id,
                        'actor_user_id' => $actor->id,
                        'payment_method' => $paymentMethod,
                        'total_amount' => $cardFee,
                        'notes' => 'Biaya penerbitan kartu member baru',
                        'transacted_at' => now(),
                    ]);

                    if ($shift) {
                        $col = $paymentMethod === PaymentMethod::Cash ? 'card_fee_cash_total' : 'card_fee_noncash_total';
                        $shift->increment($col, $cardFee);
                    }
                }

                $this->audit->log('member.registered', 'member', $member->id, [
                    'member_code' => $member->member_code,
                    'card_uid' => $uid,
                    'card_issuance_fee' => $cardFee,
                ], $actor, $device);

                return [
                    'member' => $member->fresh(['wallet', 'activeCard']),
                    'card' => $card,
                    'wallet' => $wallet,
                    'card_fee_transaction' => $feeTx,
                    'card_fee' => $cardFee,
                ];
            });
        };

        try {
            if ($idempotencyKey !== null) {
                $scope = 'member_register:'.($device?->id ?? $actor->id);
                $res = $this->idempotency->run($scope, $idempotencyKey, [
                    'uid' => $uid,
                    'phone' => $phone,
                    'full_name' => $fullName,
                    'payment_method' => $paymentMethod->value,
                ], function () use ($execute) {
                    $out = $execute();

                    return [
                        'status' => 201,
                        'resource_id' => $out['member']->id,
                        'body' => ['data' => $out],
                    ];
                });

                return $res;
            }

            return [
                'status' => 201,
                'body' => ['data' => $execute()],
                'replayed' => false,
            ];
        } catch (QueryException $e) {
            if (str_contains($e->getMessage(), '23505')) {
                throw new DomainException('CARD_UID_ALREADY_REGISTERED', 'UID kartu NFC ini sudah terdaftar.', 409);
            }
            throw $e;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function lookupByUid(string $rawUid): array
    {
        $uid = CardNormalizer::normalizeUid($rawUid);

        /** @var MemberCard|null $card */
        $card = MemberCard::query()
            ->with(['member.wallet'])
            ->where('uid', $uid)
            ->first();

        if (! $card) {
            throw new DomainException('CARD_NOT_FOUND', 'Kartu NFC tidak terdaftar di sistem.', 404, ['uid' => $uid]);
        }

        if ($card->status !== CardStatus::Active) {
            $code = match ($card->status) {
                CardStatus::Lost => 'CARD_LOST',
                CardStatus::Replaced => 'CARD_REPLACED',
                default => 'CARD_BLOCKED',
            };
            throw new DomainException($code, "Kartu dalam status {$card->status->value} dan tidak dapat digunakan.", 422, [
                'uid' => $uid,
                'card_status' => $card->status->value,
            ]);
        }

        $member = $card->member;
        if ($member->status !== MemberStatus::Active) {
            throw new DomainException(
                'MEMBER_SUSPENDED',
                "Akun member sedang {$member->status->value}.",
                422,
                ['member_status' => $member->status->value]
            );
        }

        return [
            'card' => [
                'id' => $card->id,
                'uid' => $card->uid,
                'status' => $card->status->value,
                'issued_at' => $card->issued_at?->toIso8601String(),
            ],
            'member' => [
                'id' => $member->id,
                'member_code' => $member->member_code,
                'full_name' => $member->full_name,
                'masked_phone' => CardNormalizer::maskPhone($member->phone_number),
                'status' => $member->status->value,
                'loyalty_stamp_count' => (int) ($member->loyalty_stamp_count ?? 0),
                'loyalty_free_tickets' => (int) ($member->loyalty_free_tickets ?? 0),
            ],
            'wallet' => [
                'id' => $member->wallet->id,
                'currency' => $member->wallet->currency,
                'balance' => $member->wallet->balance,
                'status' => $member->wallet->status,
            ],
        ];
    }

    public function blockCard(MemberCard $card, string $reason, User $actor, CardStatus $targetStatus = CardStatus::Blocked): MemberCard
    {
        return DB::transaction(function () use ($card, $reason, $actor, $targetStatus) {
            /** @var MemberCard $locked */
            $locked = MemberCard::query()->whereKey($card->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'status' => $targetStatus,
                'blocked_at' => now(),
                'blocked_reason' => $reason,
            ]);

            $this->audit->log('card.blocked', 'member_card', $locked->id, [
                'uid' => $locked->uid,
                'status' => $targetStatus->value,
                'reason' => $reason,
            ], $actor);

            return $locked->fresh();
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function replaceCard(
        MemberCard $oldCard,
        string $rawNewUid,
        string $reason,
        User $actor,
        PaymentMethod $paymentMethod = PaymentMethod::Cash,
        ?PosDevice $device = null,
        ?string $idempotencyKey = null,
    ): array {
        $newUid = CardNormalizer::normalizeUid($rawNewUid);

        $execute = function () use ($oldCard, $newUid, $reason, $actor, $paymentMethod, $device) {
            return DB::transaction(function () use ($oldCard, $newUid, $reason, $actor, $paymentMethod, $device) {
                $settings = Setting::current();
                $replacementFee = $settings->card_replacement_fee;
                $shift = null;

                if ($replacementFee > 0) {
                    $openShift = $this->shifts->requireOpenShift($actor, $device);
                    $shift = Shift::query()->whereKey($openShift->id)->lockForUpdate()->firstOrFail();
                } else {
                    $openShift = $this->shifts->currentOpenForUser($actor);
                    if ($openShift) {
                        $shift = Shift::query()->whereKey($openShift->id)->lockForUpdate()->first();
                    }
                }

                /** @var MemberCard $lockedOld */
                $lockedOld = MemberCard::query()->whereKey($oldCard->id)->lockForUpdate()->firstOrFail();

                if (in_array($lockedOld->status, [CardStatus::Replaced, CardStatus::Retired], true)) {
                    throw new DomainException('CARD_ALREADY_REPLACED', 'Kartu lama sudah diganti sebelumnya.', 422);
                }

                if (MemberCard::query()->where('uid', $newUid)->exists()) {
                    throw new DomainException('CARD_UID_ALREADY_REGISTERED', 'UID kartu baru sudah terdaftar.', 409);
                }

                /** @var Member $member */
                $member = Member::query()->with('wallet')->findOrFail($lockedOld->member_id);

                $newCard = MemberCard::query()->create([
                    'uid' => $newUid,
                    'member_id' => $member->id,
                    'status' => CardStatus::Active,
                    'issued_at' => now(),
                    'created_by' => $actor->id,
                ]);

                $lockedOld->update([
                    'status' => CardStatus::Lost,
                    'blocked_at' => now(),
                    'blocked_reason' => $reason,
                    'replaced_by_card_id' => $newCard->id,
                ]);

                $feeTx = null;
                if ($replacementFee > 0) {
                    $feeTx = Transaction::query()->create([
                        'transaction_number' => CardNormalizer::generateCode('TRX'),
                        'type' => TransactionType::CardReplacement,
                        'status' => 'completed',
                        'member_id' => $member->id,
                        'card_id' => $newCard->id,
                        'wallet_id' => $member->wallet->id,
                        'shift_id' => $shift?->id,
                        'pos_device_id' => $device?->id,
                        'actor_user_id' => $actor->id,
                        'payment_method' => $paymentMethod,
                        'total_amount' => $replacementFee,
                        'notes' => "Penggantian kartu hilang/rusak: {$reason}",
                        'transacted_at' => now(),
                    ]);

                    if ($shift) {
                        $col = $paymentMethod === PaymentMethod::Cash ? 'card_fee_cash_total' : 'card_fee_noncash_total';
                        $shift->increment($col, $replacementFee);
                    }
                }

                $this->audit->log('card.replaced', 'member_card', $newCard->id, [
                    'old_card_id' => $lockedOld->id,
                    'old_uid' => $lockedOld->uid,
                    'new_uid' => $newUid,
                    'member_id' => $member->id,
                    'preserved_balance' => $member->wallet->balance,
                    'replacement_fee' => $replacementFee,
                    'reason' => $reason,
                ], $actor, $device);

                return [
                    'old_card' => $lockedOld->fresh(),
                    'new_card' => $newCard,
                    'member' => $member,
                    'wallet' => $member->wallet,
                    'replacement_fee' => $replacementFee,
                    'fee_transaction' => $feeTx,
                ];
            });
        };

        if ($idempotencyKey !== null) {
            return $this->idempotency->run(
                'card_replace:'.($device?->id ?? $actor->id),
                $idempotencyKey,
                [
                    'old_card_id' => $oldCard->id,
                    'new_uid' => $newUid,
                    'reason' => $reason,
                    'payment_method' => $paymentMethod->value,
                ],
                function () use ($execute) {
                    $out = $execute();

                    return ['status' => 201, 'resource_id' => $out['new_card']->id, 'body' => ['data' => $out]];
                }
            );
        }

        return ['status' => 201, 'body' => ['data' => $execute()], 'replayed' => false];
    }
}
