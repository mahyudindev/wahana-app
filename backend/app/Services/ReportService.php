<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array{from_utc: CarbonInterface, to_utc: CarbonInterface, from_wib: string, to_wib: string}
     */
    public function resolvePeriod(array $filters): array
    {
        $preset = (string) ($filters['period'] ?? 'this_month');
        $nowWib = now()->setTimezone('Asia/Jakarta');

        [$fromWib, $toWib] = match ($preset) {
            'today' => [$nowWib->copy()->startOfDay(), $nowWib->copy()->endOfDay()],
            'yesterday' => [$nowWib->copy()->subDay()->startOfDay(), $nowWib->copy()->subDay()->endOfDay()],
            'this_week' => [$nowWib->copy()->startOfWeek(), $nowWib->copy()->endOfDay()],
            'custom' => [
                Carbon::parse((string) ($filters['from'] ?? $nowWib->toDateString()), 'Asia/Jakarta')->startOfDay(),
                Carbon::parse((string) ($filters['to'] ?? $nowWib->toDateString()), 'Asia/Jakarta')->endOfDay(),
            ],
            default => [$nowWib->copy()->startOfMonth(), $nowWib->copy()->endOfDay()],
        };

        return [
            'from_utc' => $fromWib->copy()->setTimezone('UTC'),
            'to_utc' => $toWib->copy()->setTimezone('UTC'),
            'from_wib' => $fromWib->format('Y-m-d'),
            'to_wib' => $toWib->format('Y-m-d'),
        ];
    }

    /**
     * Single-query PostgreSQL financial KPI aggregation separating Wallet Liability vs Play Revenue.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function overview(CarbonInterface $fromUtc, CarbonInterface $toUtc, array $filters = []): array
    {
        $txAgg = $this->baseTxQuery($fromUtc, $toUtc, $filters)
            ->selectRaw(<<<'SQL'
                COALESCE(SUM(CASE WHEN type = 'PLAY_CHARGE' THEN total_amount ELSE 0 END), 0) AS gross_play_revenue,
                COALESCE(SUM(CASE WHEN type IN ('REFUND', 'REVERSAL') THEN total_amount ELSE 0 END), 0) AS refund_total,
                COALESCE(SUM(CASE WHEN type = 'TOPUP' THEN total_amount ELSE 0 END), 0) AS topup_volume,
                COALESCE(SUM(CASE WHEN type IN ('CARD_ISSUANCE', 'CARD_REPLACEMENT') THEN total_amount ELSE 0 END), 0) AS card_fee_revenue,
                COALESCE(SUM(CASE WHEN type IN ('TOPUP', 'CARD_ISSUANCE', 'CARD_REPLACEMENT') AND payment_method = 'cash' THEN total_amount ELSE 0 END), 0) AS cash_collected,
                COALESCE(SUM(CASE WHEN type IN ('TOPUP', 'CARD_ISSUANCE', 'CARD_REPLACEMENT') AND payment_method = 'noncash' THEN total_amount ELSE 0 END), 0) AS noncash_collected,
                COUNT(*) AS tx_count,
                COUNT(*) FILTER (WHERE type = 'TOPUP') AS topup_count,
                COUNT(*) FILTER (WHERE type = 'PLAY_CHARGE') AS play_count,
                COUNT(*) FILTER (WHERE type IN ('REFUND', 'REVERSAL')) AS refund_count
            SQL)
            ->first();

        $walletAgg = DB::table('wallets')
            ->selectRaw('COALESCE(SUM(balance), 0) AS outstanding_liability, COUNT(*) FILTER (WHERE balance > 0) AS funded_wallets')
            ->first();

        $memberAgg = DB::table('members')
            ->selectRaw(
                'COUNT(*) FILTER (WHERE status = ?) AS active_members, COUNT(*) FILTER (WHERE created_at BETWEEN ? AND ?) AS new_members',
                ['active', $fromUtc, $toUtc]
            )
            ->first();

        $shiftAgg = DB::table('shifts')
            ->selectRaw(
                'COUNT(*) FILTER (WHERE status = ?) AS open_shifts_count, COALESCE(SUM(CASE WHEN closed_at BETWEEN ? AND ? THEN cash_variance ELSE 0 END), 0) AS period_cash_variance',
                ['open', $fromUtc, $toUtc]
            )
            ->first();

        $grossPlay = (int) ($txAgg->gross_play_revenue ?? 0);
        $refunds = (int) ($txAgg->refund_total ?? 0);
        $playCount = (int) ($txAgg->play_count ?? 0);

        return [
            'gross_play_revenue' => $grossPlay,
            'refund_total' => $refunds,
            'net_play_revenue' => $grossPlay - $refunds,
            'card_fee_revenue' => (int) ($txAgg->card_fee_revenue ?? 0),
            'topup_volume' => (int) ($txAgg->topup_volume ?? 0),
            'cash_collected' => (int) ($txAgg->cash_collected ?? 0),
            'noncash_collected' => (int) ($txAgg->noncash_collected ?? 0),
            'outstanding_wallet_liability' => (int) ($walletAgg->outstanding_liability ?? 0),
            'funded_wallets' => (int) ($walletAgg->funded_wallets ?? 0),
            'tx_count' => (int) ($txAgg->tx_count ?? 0),
            'topup_count' => (int) ($txAgg->topup_count ?? 0),
            'play_count' => $playCount,
            'refund_count' => (int) ($txAgg->refund_count ?? 0),
            'average_play_value' => $playCount > 0 ? intdiv($grossPlay, $playCount) : 0,
            'active_members' => (int) ($memberAgg->active_members ?? 0),
            'new_members' => (int) ($memberAgg->new_members ?? 0),
            'open_shifts_count' => (int) ($shiftAgg->open_shifts_count ?? 0),
            'period_cash_variance' => (int) ($shiftAgg->period_cash_variance ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    public function dailySeries(CarbonInterface $fromUtc, CarbonInterface $toUtc, array $filters = []): array
    {
        $rows = $this->baseTxQuery($fromUtc, $toUtc, $filters)
            ->selectRaw(<<<'SQL'
                TO_CHAR(transacted_at AT TIME ZONE 'Asia/Jakarta', 'YYYY-MM-DD') AS date_wib,
                COALESCE(SUM(CASE WHEN type = 'PLAY_CHARGE' THEN total_amount ELSE 0 END), 0) AS play_revenue,
                COALESCE(SUM(CASE WHEN type = 'TOPUP' THEN total_amount ELSE 0 END), 0) AS topup_volume,
                COALESCE(SUM(CASE WHEN type IN ('CARD_ISSUANCE', 'CARD_REPLACEMENT') THEN total_amount ELSE 0 END), 0) AS card_fee_revenue,
                COALESCE(SUM(CASE WHEN type IN ('REFUND', 'REVERSAL') THEN total_amount ELSE 0 END), 0) AS refund_total,
                COUNT(*) AS tx_count
            SQL)
            ->groupByRaw("TO_CHAR(transacted_at AT TIME ZONE 'Asia/Jakarta', 'YYYY-MM-DD')")
            ->orderBy('date_wib')
            ->get();

        return $rows->map(fn ($r) => [
            'date' => $r->date_wib,
            'play_revenue' => (int) $r->play_revenue,
            'topup_volume' => (int) $r->topup_volume,
            'card_fee_revenue' => (int) $r->card_fee_revenue,
            'refund_total' => (int) $r->refund_total,
            'net_play_revenue' => (int) $r->play_revenue - (int) $r->refund_total,
            'tx_count' => (int) $r->tx_count,
        ])->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    public function wahanaBreakdown(CarbonInterface $fromUtc, CarbonInterface $toUtc, array $filters = []): array
    {
        $query = DB::table('transaction_items as ti')
            ->join('transactions as t', 't.id', '=', 'ti.transaction_id')
            ->leftJoin('wahana as w', 'w.id', '=', 'ti.wahana_id')
            ->where('t.type', 'PLAY_CHARGE')
            ->where('t.status', 'completed')
            ->whereBetween('t.transacted_at', [$fromUtc, $toUtc]);

        if (! empty($filters['pos_device_id'])) {
            $query->where('t.pos_device_id', $filters['pos_device_id']);
        }

        if (! empty($filters['actor_user_id'])) {
            $query->where('t.actor_user_id', $filters['actor_user_id']);
        }

        if (! empty($filters['wahana_id'])) {
            $query->where('ti.wahana_id', $filters['wahana_id']);
        }

        $rows = $query
            ->selectRaw(<<<'SQL'
                COALESCE(w.code, 'N/A') AS wahana_code,
                COALESCE(w.name, ti.item_name) AS wahana_name,
                COUNT(DISTINCT t.id) AS tx_count,
                COALESCE(SUM(ti.quantity), 0) AS guest_count,
                COALESCE(SUM(ti.subtotal), 0) AS gross_revenue
            SQL)
            ->groupByRaw('COALESCE(w.code, \'N/A\'), COALESCE(w.name, ti.item_name)')
            ->orderByDesc('gross_revenue')
            ->get();

        return $rows->map(fn ($r) => [
            'wahana_code' => $r->wahana_code,
            'wahana_name' => $r->wahana_name,
            'tx_count' => (int) $r->tx_count,
            'guest_count' => (int) $r->guest_count,
            'gross_revenue' => (int) $r->gross_revenue,
        ])->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    public function hourlyTraffic(CarbonInterface $fromUtc, CarbonInterface $toUtc, array $filters = []): array
    {
        $rows = $this->baseTxQuery($fromUtc, $toUtc, $filters)
            ->where('type', 'PLAY_CHARGE')
            ->selectRaw("EXTRACT(HOUR FROM transacted_at AT TIME ZONE 'Asia/Jakarta')::int AS hour_wib, COUNT(*) AS tx_count, COALESCE(SUM(total_amount), 0) AS revenue")
            ->groupByRaw("EXTRACT(HOUR FROM transacted_at AT TIME ZONE 'Asia/Jakarta')::int")
            ->orderBy('hour_wib')
            ->get();

        return $rows->map(fn ($r) => [
            'hour' => str_pad((string) $r->hour_wib, 2, '0', STR_PAD_LEFT).':00',
            'tx_count' => (int) $r->tx_count,
            'revenue' => (int) $r->revenue,
        ])->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function cashierShifts(CarbonInterface $fromUtc, CarbonInterface $toUtc): array
    {
        $rows = DB::table('shifts as s')
            ->join('users as u', 'u.id', '=', 's.cashier_user_id')
            ->leftJoin('pos_devices as d', 'd.id', '=', 's.pos_device_id')
            ->whereBetween('s.opened_at', [$fromUtc, $toUtc])
            ->select([
                's.id',
                's.shift_number',
                'u.name as cashier_name',
                'd.name as device_name',
                's.status',
                's.opening_cash',
                's.cash_topup_total',
                's.noncash_topup_total',
                's.card_fee_cash_total',
                's.card_fee_noncash_total',
                's.expected_cash',
                's.actual_cash',
                's.cash_variance',
                's.opened_at',
                's.closed_at',
            ])
            ->orderByDesc('s.opened_at')
            ->get();

        return $rows->map(fn ($r) => [
            'id' => $r->id,
            'shift_number' => $r->shift_number,
            'cashier_name' => $r->cashier_name,
            'device_name' => $r->device_name ?? 'Web / Kasir',
            'status' => $r->status,
            'opening_cash' => (int) $r->opening_cash,
            'cash_topup_total' => (int) $r->cash_topup_total,
            'noncash_topup_total' => (int) $r->noncash_topup_total,
            'card_fee_cash_total' => (int) $r->card_fee_cash_total,
            'card_fee_noncash_total' => (int) $r->card_fee_noncash_total,
            'expected_cash' => $r->expected_cash !== null ? (int) $r->expected_cash : null,
            'actual_cash' => $r->actual_cash !== null ? (int) $r->actual_cash : null,
            'cash_variance' => $r->cash_variance !== null ? (int) $r->cash_variance : null,
            'opened_at_wib' => Carbon::parse($r->opened_at)->setTimezone('Asia/Jakarta')->format('d/m/Y H:i'),
            'closed_at_wib' => $r->closed_at ? Carbon::parse($r->closed_at)->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') : null,
        ])->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function topActiveMembers(CarbonInterface $fromUtc, CarbonInterface $toUtc, int $limit = 10): array
    {
        $rows = DB::table('transactions as t')
            ->join('members as m', 'm.id', '=', 't.member_id')
            ->where('t.type', 'PLAY_CHARGE')
            ->where('t.status', 'completed')
            ->whereBetween('t.transacted_at', [$fromUtc, $toUtc])
            ->selectRaw('m.member_code, m.full_name, m.phone_number, COUNT(*) AS play_count, COALESCE(SUM(t.total_amount), 0) AS total_spent')
            ->groupBy(['m.id', 'm.member_code', 'm.full_name', 'm.phone_number'])
            ->orderByDesc('total_spent')
            ->limit($limit)
            ->get();

        return $rows->map(fn ($r) => [
            'member_code' => $r->member_code,
            'full_name' => $r->full_name,
            'masked_phone' => CardNormalizer::maskPhone($r->phone_number),
            'play_count' => (int) $r->play_count,
            'total_spent' => (int) $r->total_spent,
        ])->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    public function transactionRowsForExport(CarbonInterface $fromUtc, CarbonInterface $toUtc, array $filters = [], int $limit = 1000): array
    {
        $rows = DB::table('transactions as t')
            ->leftJoin('members as m', 'm.id', '=', 't.member_id')
            ->leftJoin('users as u', 'u.id', '=', 't.actor_user_id')
            ->leftJoin('pos_devices as d', 'd.id', '=', 't.pos_device_id')
            ->where('t.status', 'completed')
            ->whereBetween('t.transacted_at', [$fromUtc, $toUtc])
            ->when(! empty($filters['type']), fn ($q) => $q->where('t.type', $filters['type']))
            ->when(! empty($filters['pos_device_id']), fn ($q) => $q->where('t.pos_device_id', $filters['pos_device_id']))
            ->when(! empty($filters['actor_user_id']), fn ($q) => $q->where('t.actor_user_id', $filters['actor_user_id']))
            ->select([
                't.transaction_number',
                't.transacted_at',
                't.type',
                't.payment_method',
                't.total_amount',
                't.notes',
                'm.member_code',
                'm.full_name as member_name',
                'u.name as staff_name',
                'd.name as device_name',
            ])
            ->orderByDesc('t.transacted_at')
            ->limit($limit)
            ->get();

        return $rows->map(fn ($r) => [
            'transaction_number' => $r->transaction_number,
            'transacted_at_wib' => Carbon::parse($r->transacted_at)->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s'),
            'type' => $r->type,
            'payment_method' => $r->payment_method,
            'total_amount' => (int) $r->total_amount,
            'member_code' => $r->member_code ?? '-',
            'member_name' => $r->member_name ?? '-',
            'staff_name' => $r->staff_name ?? '-',
            'device_name' => $r->device_name ?? 'Web',
            'notes' => $r->notes ?? '',
        ])->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function baseTxQuery(CarbonInterface $fromUtc, CarbonInterface $toUtc, array $filters): Builder
    {
        return DB::table('transactions')
            ->where('status', 'completed')
            ->whereBetween('transacted_at', [$fromUtc, $toUtc])
            ->when(! empty($filters['pos_device_id']), fn ($q) => $q->where('pos_device_id', $filters['pos_device_id']))
            ->when(! empty($filters['actor_user_id']), fn ($q) => $q->where('actor_user_id', $filters['actor_user_id']))
            ->when(! empty($filters['type']), fn ($q) => $q->where('type', $filters['type']))
            ->when(! empty($filters['wahana_id']), function ($q) use ($filters) {
                $q->whereExists(function ($sub) use ($filters) {
                    $sub->selectRaw('1')
                        ->from('transaction_items')
                        ->whereColumn('transaction_items.transaction_id', 'transactions.id')
                        ->where('transaction_items.wahana_id', $filters['wahana_id']);
                });
            });
    }
}
