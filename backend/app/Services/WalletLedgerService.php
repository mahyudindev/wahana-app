<?php

namespace App\Services;

use App\Enums\LedgerEntryType;
use App\Exceptions\DomainException;
use App\Models\PosDevice;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletLedger;

class WalletLedgerService
{
    public function lockWallet(string $walletId): Wallet
    {
        /** @var Wallet|null $wallet */
        $wallet = Wallet::query()->whereKey($walletId)->lockForUpdate()->first();

        if (! $wallet) {
            throw new DomainException('WALLET_NOT_FOUND', 'Wallet member tidak ditemukan.', 404);
        }

        if ($wallet->status !== 'active') {
            throw new DomainException(
                'WALLET_FROZEN',
                'Wallet member sedang dibekukan atau tidak aktif.',
                422,
                ['wallet_status' => $wallet->status]
            );
        }

        return $wallet;
    }

    public function postEntry(
        Wallet $lockedWallet,
        Transaction $transaction,
        LedgerEntryType $entryType,
        int $signedAmount,
        User $actor,
        ?Shift $shift = null,
        ?PosDevice $device = null,
        ?string $notes = null,
        bool $enforceMaxCap = true,
    ): WalletLedger {
        if ($signedAmount === 0) {
            throw new DomainException('INVALID_AMOUNT', 'Nominal mutasi ledger tidak boleh nol.', 422);
        }

        $balanceBefore = $lockedWallet->balance;
        $balanceAfter = $balanceBefore + $signedAmount;

        if ($balanceAfter < 0) {
            throw new DomainException(
                'INSUFFICIENT_BALANCE',
                'Saldo member tidak mencukupi untuk transaksi ini.',
                422,
                [
                    'current_balance' => $balanceBefore,
                    'required_amount' => abs($signedAmount),
                    'shortfall' => abs($signedAmount) - $balanceBefore,
                ]
            );
        }

        if ($signedAmount > 0 && $enforceMaxCap) {
            $maxCap = Setting::current()->max_wallet_balance;
            if ($balanceAfter > $maxCap) {
                throw new DomainException(
                    'MAX_BALANCE_EXCEEDED',
                    "Saldo maksimum kartu (Rp ".number_format($maxCap, 0, ',', '.').') terlampaui.',
                    422,
                    [
                        'current_balance' => $balanceBefore,
                        'max_wallet_balance' => $maxCap,
                    ]
                );
            }
        }

        $nextSeq = $lockedWallet->last_sequence_no + 1;

        $entry = WalletLedger::query()->create([
            'wallet_id' => $lockedWallet->id,
            'member_id' => $lockedWallet->member_id,
            'transaction_id' => $transaction->id,
            'shift_id' => $shift?->id,
            'pos_device_id' => $device?->id,
            'actor_user_id' => $actor->id,
            'entry_type' => $entryType,
            'signed_amount' => $signedAmount,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
            'sequence_no' => $nextSeq,
            'notes' => $notes,
            'created_at' => $transaction->transacted_at ?? now(),
        ]);

        $lockedWallet->update([
            'balance' => $balanceAfter,
            'last_sequence_no' => $nextSeq,
        ]);

        return $entry;
    }
}
