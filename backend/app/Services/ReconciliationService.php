<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ReconciliationService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Run PostgreSQL parity checks across wallets, wallet_ledger, and shifts.
     *
     * @return array{ok: bool, wallet_mismatches: list<array<string, mixed>>, sequence_mismatches: list<array<string, mixed>>, shift_mismatches: list<array<string, mixed>>, checked_at: string}
     */
    public function run(bool $freezeMismatched = true): array
    {
        $walletMismatches = DB::select(<<<'SQL'
            SELECT w.id, w.member_id, w.balance, COALESCE(SUM(l.signed_amount), 0) AS ledger_sum
            FROM wallets w
            LEFT JOIN wallet_ledger l ON l.wallet_id = w.id
            GROUP BY w.id, w.member_id, w.balance
            HAVING w.balance <> COALESCE(SUM(l.signed_amount), 0)
        SQL);

        $sequenceMismatches = DB::select(<<<'SQL'
            SELECT w.id, w.last_sequence_no, COUNT(l.id) AS entry_count, COALESCE(MAX(l.sequence_no), 0) AS max_seq
            FROM wallets w
            LEFT JOIN wallet_ledger l ON l.wallet_id = w.id
            GROUP BY w.id, w.last_sequence_no
            HAVING w.last_sequence_no <> COUNT(l.id) OR w.last_sequence_no <> COALESCE(MAX(l.sequence_no), 0)
        SQL);

        $shiftMismatches = DB::select(<<<'SQL'
            SELECT s.id, s.shift_number, s.cash_topup_total,
                   COALESCE(SUM(CASE WHEN t.type = 'TOPUP' AND t.payment_method = 'cash' THEN t.total_amount ELSE 0 END), 0) AS actual_cash_topup
            FROM shifts s
            LEFT JOIN transactions t ON t.shift_id = s.id AND t.status = 'completed'
            GROUP BY s.id, s.shift_number, s.cash_topup_total
            HAVING s.cash_topup_total <> COALESCE(SUM(CASE WHEN t.type = 'TOPUP' AND t.payment_method = 'cash' THEN t.total_amount ELSE 0 END), 0)
        SQL);

        $allOk = count($walletMismatches) === 0 && count($sequenceMismatches) === 0 && count($shiftMismatches) === 0;

        if (! $allOk && $freezeMismatched) {
            $ids = array_unique(array_merge(
                array_map(fn ($r) => $r->id, $walletMismatches),
                array_map(fn ($r) => $r->id, $sequenceMismatches),
            ));

            if (count($ids) > 0) {
                DB::table('wallets')->whereIn('id', $ids)->update(['status' => 'frozen']);
            }

            $this->audit->log('reconciliation.mismatch_detected', 'system', null, [
                'wallet_mismatches' => $walletMismatches,
                'sequence_mismatches' => $sequenceMismatches,
                'shift_mismatches' => $shiftMismatches,
            ]);
        }

        return [
            'ok' => $allOk,
            'wallet_mismatches' => array_map(fn ($r) => (array) $r, $walletMismatches),
            'sequence_mismatches' => array_map(fn ($r) => (array) $r, $sequenceMismatches),
            'shift_mismatches' => array_map(fn ($r) => (array) $r, $shiftMismatches),
            'checked_at' => now()->toIso8601String(),
        ];
    }
}
