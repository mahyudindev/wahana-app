<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AppShell from '@/components/AppShell.svelte';
    import StatCard from '@/components/StatCard.svelte';
    import SvgBarChart from '@/components/SvgBarChart.svelte';
    import DashboardActivitySection from '@/components/DashboardActivitySection.svelte';
    import ShadcnSelect from '@/components/ShadcnSelect.svelte';
    import ShadcnDatePicker from '@/components/ShadcnDatePicker.svelte';
    import * as Card from '@/components/ui/card';
    import { Button } from '@/components/ui/button';
    import { formatIdr, formatNumber } from '$lib/format';
    import TrendingUp from '@lucide/svelte/icons/trending-up';
    import Wallet from '@lucide/svelte/icons/wallet';
    import ArrowDownRight from '@lucide/svelte/icons/arrow-down-right';
    import MonitorSmartphone from '@lucide/svelte/icons/monitor-smartphone';

    let {
        filters,
        overview,
        dailySeries,
        ticketBreakdown,
        recentTransactions,
        openShifts,
        devices,
    }: {
        filters: { period: string; from: string; to: string; pos_device_id: string };
        overview: Record<string, number>;
        dailySeries: Array<{ date: string; ticket_revenue: number; expenses: number; topup_volume: number; card_fee_revenue: number; tx_count: number }>;
        ticketBreakdown: Array<{ ticket_code: string; ticket_name: string; tx_count: number; qty_sold: number; guest_count: number; gross_revenue: number }>;
        recentTransactions: Array<any>;
        openShifts: Array<any>;
        devices: Array<{ id: string; device_code: string; name: string; status: string }>;
    } = $props();

    let period = $state(filters.period);
    let from = $state(filters.from);
    let to = $state(filters.to);
    let deviceId = $state(filters.pos_device_id);

    $effect(() => {
        period = filters.period;
        from = filters.from;
        to = filters.to;
        deviceId = filters.pos_device_id;
    });

    function selectPeriod(next: string): void {
        period = next;
        if (next !== 'custom') {
            applyFilters(next);
        }
    }

    function applyFilters(targetPeriod = period): void {
        router.get('/dashboard', {
            period: targetPeriod,
            ...(targetPeriod === 'custom' ? { from, to } : {}),
            ...(deviceId ? { pos_device_id: deviceId } : {}),
        }, { preserveState: true, replace: true });
    }

    const periodPills = [
        { value: 'today', label: 'Hari Ini' },
        { value: 'this_week', label: 'Minggu Ini' },
        { value: 'this_month', label: 'Bulan Ini' },
        { value: 'custom', label: 'Kustom' },
    ];

    const deviceOptions = $derived([
        { value: '', label: 'Semua Terminal' },
        ...devices.map((dev) => ({ value: dev.id, label: `${dev.device_code} - ${dev.name}` })),
    ]);

    const activeDevicesCount = $derived(devices.filter((d) => d.status === 'active').length);
    const hasPaymentData = $derived(
        (overview.cash_collected ?? 0) > 0 ||
        (overview.noncash_collected ?? 0) > 0 ||
        (overview.card_fee_revenue ?? 0) > 0 ||
        (overview.topup_volume ?? 0) > 0
    );

    const paymentTotal = $derived(Math.max(1, (overview.cash_collected ?? 0) + (overview.noncash_collected ?? 0)));
    const cashShare = $derived(Math.round(((overview.cash_collected ?? 0) / paymentTotal) * 100));
    const noncashShare = $derived(Math.round(((overview.noncash_collected ?? 0) / paymentTotal) * 100));

    const chartItems = $derived(
        dailySeries.map((d) => ({
            label: d.date,
            primary: d.ticket_revenue,
            secondary: d.expenses,
        }))
    );

    const revenueSpark = $derived(dailySeries.map((d) => d.ticket_revenue));
    const expenseSpark = $derived(dailySeries.map((d) => d.expenses));
    const topupSpark = $derived(dailySeries.map((d) => d.topup_volume));
</script>

<AppShell title="Ringkasan Operasional" subtitle="Waktu tampil dalam Asia/Jakarta (WIB)">
    {#snippet actions()}
        <ShadcnSelect
            id="dash-device"
            bind:value={deviceId}
            options={deviceOptions}
            onValueChange={() => applyFilters()}
            class="w-full sm:w-44"
        />
    {/snippet}

    <!-- Period Segmented Pills -->
    <div class="flex flex-wrap items-center justify-between gap-2.5">
        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex items-center gap-1 rounded-full bg-muted p-0.5" role="group" aria-label="Pilih periode laporan">
                {#each periodPills as pill}
                    <button
                        type="button"
                        onclick={() => selectPeriod(pill.value)}
                        aria-pressed={period === pill.value}
                        class="min-h-[28px] rounded-full px-3 text-xs font-medium transition-colors {period === pill.value
                            ? 'bg-[#181e2c] text-white shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'}"
                    >
                        {pill.label}
                    </button>
                {/each}
            </div>

            {#if period === 'custom'}
                <div class="flex flex-wrap items-center gap-2">
                    <ShadcnDatePicker id="dash-from" bind:value={from} class="w-36" />
                    <ShadcnDatePicker id="dash-to" bind:value={to} class="w-36" />
                    <Button type="button" size="sm" onclick={() => applyFilters('custom')}>Terapkan</Button>
                </div>
            {/if}
        </div>

        <div class="inline-flex items-center gap-1.5 rounded-full border border-border bg-card px-2.5 py-1 text-xs text-muted-foreground">
            <MonitorSmartphone class="size-3.5 text-[#1d69d4]" aria-hidden="true" />
            <span>{activeDevicesCount} / {devices.length} terminal POS aktif</span>
        </div>
    </div>

    <!-- Row 1: 3 Primary KPI Cards -->
    <section aria-label="Metrik Keuangan Utama" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <StatCard
            label="Pendapatan Tiket Bersih"
            value={formatIdr(overview.net_ticket_revenue)}
            hint={`${formatNumber(overview.guest_count)} pengunjung · Kotor ${formatIdr(overview.gross_ticket_revenue)}`}
            tone="blue"
            sparkline={revenueSpark}
        >
            {#snippet icon()}
                <TrendingUp class="size-3.5" />
            {/snippet}
        </StatCard>

        <StatCard
            label="Total Pengeluaran"
            value={formatIdr(overview.total_expenses)}
            hint={`${formatNumber(overview.expense_count)} catatan · Laba ${formatIdr(overview.operating_net_income)}`}
            tone="amber"
            sparkline={expenseSpark}
        >
            {#snippet icon()}
                <ArrowDownRight class="size-3.5" />
            {/snippet}
        </StatCard>

        <StatCard
            label="Saldo Member Mengendap"
            value={formatIdr(overview.outstanding_wallet_liability)}
            hint={`${formatNumber(overview.active_members)} member aktif · ${formatNumber(overview.open_shifts_count)} shift buka`}
            tone="emerald"
            sparkline={topupSpark}
        >
            {#snippet icon()}
                <Wallet class="size-3.5" />
            {/snippet}
        </StatCard>
    </section>

    <!-- Row 2: Payment Breakdown (4 cols) + Revenue vs Expense Chart (8 cols) -->
    <section class="grid grid-cols-1 gap-3 lg:grid-cols-12">
        <Card.Root class="rounded-xl border border-border bg-card shadow-[0_1px_2px_rgba(15,23,42,0.05)] ring-0 lg:col-span-4">
            <Card.Header class="pb-1">
                <Card.Title class="text-[13px] font-semibold">Ringkasan Pembayaran &amp; Kas</Card.Title>
                <Card.Description class="text-[11px]">Penerimaan top-up &amp; biaya kartu pada periode terpilih</Card.Description>
            </Card.Header>
            <Card.Content class="flex min-h-[200px] flex-col justify-between gap-3">
                {#if !hasPaymentData}
                    <div class="flex flex-1 flex-col items-center justify-center py-5 text-center">
                        <div class="mb-2.5 flex size-11 items-center justify-center rounded-full bg-muted text-muted-foreground">
                            <Wallet class="size-5" aria-hidden="true" />
                        </div>
                        <p class="text-[13px] font-semibold text-foreground">Belum ada data pembayaran</p>
                        <p class="mt-0.5 max-w-[220px] text-[11px] text-muted-foreground">
                            Data akan muncul otomatis setelah transaksi masuk dari POS.
                        </p>
                    </div>
                {:else}
                    <div class="space-y-3">
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-foreground">Tunai Kasir</span>
                                <span class="font-money font-semibold text-foreground">{formatIdr(overview.cash_collected)}</span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                <div class="h-full rounded-full bg-[#1d69d4]" style="width: {cashShare}%"></div>
                            </div>
                        </div>

                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-foreground">Non-Tunai (QRIS / EDC)</span>
                                <span class="font-money font-semibold text-foreground">{formatIdr(overview.noncash_collected)}</span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                <div class="h-full rounded-full bg-[#10b981]" style="width: {noncashShare}%"></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 border-t border-border pt-3 text-xs">
                            <div class="rounded-lg bg-muted/60 p-2.5">
                                <p class="text-[11px] text-muted-foreground">Volume Top-Up</p>
                                <p class="font-money mt-0.5 text-[13px] font-bold text-foreground">{formatIdr(overview.topup_volume)}</p>
                                <p class="text-[10px] text-muted-foreground">{formatNumber(overview.topup_count)}x transaksi</p>
                            </div>
                            <div class="rounded-lg bg-muted/60 p-2.5">
                                <p class="text-[11px] text-muted-foreground">Biaya Kartu</p>
                                <p class="font-money mt-0.5 text-[13px] font-bold text-foreground">{formatIdr(overview.card_fee_revenue)}</p>
                                <p class="text-[10px] text-muted-foreground">Baru &amp; pengganti</p>
                            </div>
                        </div>
                    </div>
                {/if}
            </Card.Content>
        </Card.Root>

        <Card.Root class="rounded-xl border border-border bg-card shadow-[0_1px_2px_rgba(15,23,42,0.05)] ring-0 lg:col-span-8">
            <Card.Header class="flex flex-row items-start justify-between gap-2 pb-1">
                <div class="space-y-0.5">
                    <Card.Title class="text-[13px] font-semibold">Grafik Pendapatan Tiket vs Pengeluaran</Card.Title>
                    <Card.Description class="text-[11px]">
                        Perbandingan pendapatan tiket masuk dan beban pengeluaran operasional harian (WIB).
                    </Card.Description>
                </div>
                <Button variant="link" size="sm" href="/reports" class="h-auto shrink-0 p-0 text-xs text-[#12417c]">
                    Lihat Laporan
                </Button>
            </Card.Header>
            <Card.Content>
                <SvgBarChart
                    title="Grafik Pendapatan Tiket vs Pengeluaran (WIB)"
                    primaryLabel="Pendapatan Tiket"
                    secondaryLabel="Pengeluaran"
                    items={chartItems}
                />
            </Card.Content>
        </Card.Root>
    </section>

    <DashboardActivitySection {ticketBreakdown} {openShifts} {recentTransactions} />
</AppShell>
