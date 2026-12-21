<?php

namespace App\Services;

use App\Enums\ExpenseCategory;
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
     * @param  array<string, mixed>  $filters
     * @return array<string, int>
     */
    public function overview(CarbonInterface $fromUtc, CarbonInterface $toUtc, array $filters = []): array
    {
        $txAgg = $this->baseTxQuery($fromUtc, $toUtc, $filters)
            ->selectRaw(<<<'SQL'
                COALESCE(SUM(CASE WHEN type = 'ENTRY_CHARGE' THEN total_amount ELSE 0 END), 0) AS gross_ticket_revenue,
                COALESCE(SUM(CASE WHEN type IN ('REFUND', 'REVERSAL') THEN total_amount ELSE 0 END), 0) AS refund_total,
                COALESCE(SUM(CASE WHEN type = 'TOPUP' THEN total_amount ELSE 0 END), 0) AS topup_volume,
                COALESCE(SUM(CASE WHEN type IN ('CARD_ISSUANCE', 'CARD_REPLACEMENT') THEN total_amount ELSE 0 END), 0) AS card_fee_revenue,
                COALESCE(SUM(CASE WHEN type IN ('TOPUP', 'CARD_ISSUANCE', 'CARD_REPLACEMENT') AND payment_method = 'cash' THEN total_amount ELSE 0 END), 0) AS cash_collected,
                COALESCE(SUM(CASE WHEN type IN ('TOPUP', 'CARD_ISSUANCE', 'CARD_REPLACEMENT') AND payment_method = 'noncash' THEN total_amount ELSE 0 END), 0) AS noncash_collected,
                COUNT(*) AS tx_count,
                COUNT(*) FILTER (WHERE type = 'TOPUP') AS topup_count,
                COUNT(*) FILTER (WHERE type = 'ENTRY_CHARGE') AS entry_count,
                COUNT(*) FILTER (WHERE type IN ('REFUND', 'REVERSAL')) AS refund_count
            SQL)
            ->first();

        $guestAgg = DB::table('transaction_items as ti')
            ->join('transactions as t', 't.id', '=', 'ti.transaction_id')
            ->where('t.type', 'ENTRY_CHARGE')
            ->where('t.status', 'completed')
            ->whereBetween('t.transacted_at', [$fromUtc, $toUtc])
            ->when(! empty($filters['pos_device_id']), fn ($q) => $q->where('t.pos_device_id', $filters['pos_device_id']))
            ->when(! empty($filters['ticket_type_id']), fn ($q) => $q->where('ti.ticket_type_id', $filters['ticket_type_id']))
            ->selectRaw('COALESCE(SUM(ti.guest_count), 0) AS guest_count')
            ->first();

        $expenseAgg = DB::table('expenses')
            ->whereBetween('spent_at', [$fromUtc, $toUtc])
            ->when(! empty($filters['expense_category']), fn ($q) => $q->where('category', $filters['expense_category']))
            ->selectRaw('COALESCE(SUM(amount), 0) AS total_expenses, COUNT(*) AS expense_count')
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

        $grossTicket = (int) ($txAgg->gross_ticket_revenue ?? 0);
        $refunds = (int) ($txAgg->refund_total ?? 0);
        $netTicket = $grossTicket - $refunds;
        $cardFee = (int) ($txAgg->card_fee_revenue ?? 0);
        $totalExpenses = (int) ($expenseAgg->total_expenses ?? 0);
        $entryCount = (int) ($txAgg->entry_count ?? 0);

        return [
            'gross_ticket_revenue' => $grossTicket,
            'refund_total' => $refunds,
            'net_ticket_revenue' => $netTicket,
            'card_fee_revenue' => $cardFee,
            'total_expenses' => $totalExpenses,
            'expense_count' => (int) ($expenseAgg->expense_count ?? 0),
            'operating_net_income' => ($netTicket + $cardFee) - $totalExpenses,
            'topup_volume' => (int) ($txAgg->topup_volume ?? 0),
            'cash_collected' => (int) ($txAgg->cash_collected ?? 0),
            'noncash_collected' => (int) ($txAgg->noncash_collected ?? 0),
            'outstanding_wallet_liability' => (int) ($walletAgg->outstanding_liability ?? 0),
            'funded_wallets' => (int) ($walletAgg->funded_wallets ?? 0),
            'tx_count' => (int) ($txAgg->tx_count ?? 0),
            'topup_count' => (int) ($txAgg->topup_count ?? 0),
            'entry_count' => $entryCount,
            'guest_count' => (int) ($guestAgg->guest_count ?? 0),
            'refund_count' => (int) ($txAgg->refund_count ?? 0),
            'average_entry_value' => $entryCount > 0 ? intdiv($grossTicket, $entryCount) : 0,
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
        $txRows = $this->baseTxQuery($fromUtc, $toUtc, $filters)
            ->selectRaw(<<<'SQL'
                TO_CHAR(transacted_at AT TIME ZONE 'Asia/Jakarta', 'YYYY-MM-DD') AS date_wib,
                COALESCE(SUM(CASE WHEN type = 'ENTRY_CHARGE' THEN total_amount ELSE 0 END), 0) AS ticket_revenue,
                COALESCE(SUM(CASE WHEN type = 'TOPUP' THEN total_amount ELSE 0 END), 0) AS topup_volume,
                COALESCE(SUM(CASE WHEN type IN ('CARD_ISSUANCE', 'CARD_REPLACEMENT') THEN total_amount ELSE 0 END), 0) AS card_fee_revenue,
                COALESCE(SUM(CASE WHEN type IN ('REFUND', 'REVERSAL') THEN total_amount ELSE 0 END), 0) AS refund_total,
                COUNT(*) AS tx_count
            SQL)
            ->groupByRaw("TO_CHAR(transacted_at AT TIME ZONE 'Asia/Jakarta', 'YYYY-MM-DD')")
            ->get()
            ->keyBy('date_wib');

        $expRows = DB::table('expenses')
            ->whereBetween('spent_at', [$fromUtc, $toUtc])
            ->when(! empty($filters['expense_category']), fn ($q) => $q->where('category', $filters['expense_category']))
            ->selectRaw("TO_CHAR(spent_at AT TIME ZONE 'Asia/Jakarta', 'YYYY-MM-DD') AS date_wib, COALESCE(SUM(amount), 0) AS expense_total")
            ->groupByRaw("TO_CHAR(spent_at AT TIME ZONE 'Asia/Jakarta', 'YYYY-MM-DD')")
            ->get()
            ->keyBy('date_wib');

        $dates = $txRows->keys()->merge($expRows->keys())->unique()->sort()->values();

        return $dates->map(function (string $date) use ($txRows, $expRows) {
            $t = $txRows->get($date);
            $e = $expRows->get($date);
            $ticket = (int) ($t->ticket_revenue ?? 0);
            $refund = (int) ($t->refund_total ?? 0);
            $card = (int) ($t->card_fee_revenue ?? 0);
            $expense = (int) ($e->expense_total ?? 0);

            return [
                'date' => $date,
                'ticket_revenue' => $ticket,
                'topup_volume' => (int) ($t->topup_volume ?? 0),
                'card_fee_revenue' => $card,
                'refund_total' => $refund,
                'net_ticket_revenue' => $ticket - $refund,
                'expenses' => $expense,
                'operating_net' => ($ticket - $refund + $card) - $expense,
                'tx_count' => (int) ($t->tx_count ?? 0),
            ];
        })->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    public function ticketBreakdown(CarbonInterface $fromUtc, CarbonInterface $toUtc, array $filters = []): array
    {
        $rows = DB::table('transaction_items as ti')
            ->join('transactions as t', 't.id', '=', 'ti.transaction_id')
            ->leftJoin('ticket_types as tt', 'tt.id', '=', 'ti.ticket_type_id')
            ->where('t.type', 'ENTRY_CHARGE')
            ->where('t.status', 'completed')
            ->whereBetween('t.transacted_at', [$fromUtc, $toUtc])
            ->when(! empty($filters['pos_device_id']), fn ($q) => $q->where('t.pos_device_id', $filters['pos_device_id']))
            ->when(! empty($filters['ticket_type_id']), fn ($q) => $q->where('ti.ticket_type_id', $filters['ticket_type_id']))
            ->selectRaw(<<<'SQL'
                COALESCE(tt.code, 'N/A') AS ticket_code,
                COALESCE(tt.name, ti.item_name) AS ticket_name,
                COUNT(DISTINCT t.id) AS tx_count,
                COALESCE(SUM(ti.quantity), 0) AS qty_sold,
                COALESCE(SUM(ti.guest_count), 0) AS guest_count,
                COALESCE(SUM(ti.subtotal), 0) AS gross_revenue
            SQL)
            ->groupByRaw('COALESCE(tt.code, \'N/A\'), COALESCE(tt.name, ti.item_name)')
            ->orderByDesc('gross_revenue')
            ->get();

        return $rows->map(fn ($r) => [
            'ticket_code' => $r->ticket_code,
            'ticket_name' => $r->ticket_name,
            'tx_count' => (int) $r->tx_count,
            'qty_sold' => (int) $r->qty_sold,
            'guest_count' => (int) $r->guest_count,
            'gross_revenue' => (int) $r->gross_revenue,
        ])->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    public function expenseBreakdown(CarbonInterface $fromUtc, CarbonInterface $toUtc, array $filters = []): array
    {
        $rows = DB::table('expenses')
            ->whereBetween('spent_at', [$fromUtc, $toUtc])
            ->when(! empty($filters['expense_category']), fn ($q) => $q->where('category', $filters['expense_category']))
            ->selectRaw('category, COUNT(*) AS expense_count, COALESCE(SUM(amount), 0) AS total_amount')
            ->groupBy('category')
            ->orderByDesc('total_amount')
            ->get();

        return $rows->map(function ($r) {
            $enum = ExpenseCategory::tryFrom((string) $r->category);

            return [
                'category' => (string) $r->category,
                'label' => $enum?->label() ?? ucfirst((string) $r->category),
                'expense_count' => (int) $r->expense_count,
                'total_amount' => (int) $r->total_amount,
            ];
        })->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    public function expenseRowsForExport(CarbonInterface $fromUtc, CarbonInterface $toUtc, array $filters = [], int $limit = 1000): array
    {
        $rows = DB::table('expenses as e')
            ->leftJoin('users as u', 'u.id', '=', 'e.actor_user_id')
            ->whereBetween('e.spent_at', [$fromUtc, $toUtc])
            ->when(! empty($filters['expense_category']), fn ($q) => $q->where('e.category', $filters['expense_category']))
            ->select(['e.id', 'e.expense_number', 'e.category', 'e.title', 'e.amount', 'e.payment_method', 'e.spent_at', 'e.notes', 'u.name as staff_name'])
            ->orderByDesc('e.spent_at')
            ->limit($limit)
            ->get();

        return $rows->map(function ($r) {
            $enum = ExpenseCategory::tryFrom((string) $r->category);

            return [
                'id' => $r->id,
                'expense_number' => $r->expense_number,
                'spent_at_wib' => Carbon::parse($r->spent_at)->setTimezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'category' => (string) $r->category,
                'category_label' => $enum?->label() ?? ucfirst((string) $r->category),
                'title' => $r->title,
                'payment_method' => $r->payment_method,
                'amount' => (int) $r->amount,
                'staff_name' => $r->staff_name ?? '-',
                'notes' => $r->notes ?? '',
            ];
        })->all();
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
                's.id', 's.shift_number', 'u.name as cashier_name', 'd.name as device_name', 's.status',
                's.opening_cash', 's.cash_topup_total', 's.noncash_topup_total',
                's.card_fee_cash_total', 's.card_fee_noncash_total',
                's.expected_cash', 's.actual_cash', 's.cash_variance', 's.opened_at', 's.closed_at',
            ])
            ->orderByDesc('s.opened_at')
            ->get();

        return $rows->map(fn ($r) => [
            'id' => $r->id,
            'shift_number' => $r->shift_number,
            'cashier_name' => $r->cashier_name,
            'device_name' => $r->device_name ?? 'POS',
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
            ->when(! empty($filters['ticket_type_id']), function ($q) use ($filters) {
                $q->whereExists(function ($sub) use ($filters) {
                    $sub->selectRaw('1')
                        ->from('transaction_items')
                        ->whereColumn('transaction_items.transaction_id', 't.id')
                        ->where('transaction_items.ticket_type_id', $filters['ticket_type_id']);
                });
            })
            ->select([
                't.transaction_number', 't.transacted_at', 't.type', 't.payment_method', 't.total_amount',
                't.notes', 'm.member_code', 'm.full_name as member_name', 'u.name as staff_name', 'd.name as device_name',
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
            'device_name' => $r->device_name ?? 'POS',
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
            ->when(! empty($filters['type']), fn ($q) => $q->where('type', $filters['type']))
            ->when(! empty($filters['ticket_type_id']), function ($q) use ($filters) {
                $q->whereExists(function ($sub) use ($filters) {
                    $sub->selectRaw('1')
                        ->from('transaction_items')
                        ->whereColumn('transaction_items.transaction_id', 'transactions.id')
                        ->where('transaction_items.ticket_type_id', $filters['ticket_type_id']);
                });
            });
    }
}
