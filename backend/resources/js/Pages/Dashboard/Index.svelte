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
    import Activity from '@lucide/svelte/icons/activity';
    import TrendingUp from '@lucide/svelte/icons/trending-up';
    import Wallet from '@lucide/svelte/icons/wallet';
    import FileText from '@lucide/svelte/icons/file-text';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import MonitorSmartphone from '@lucide/svelte/icons/monitor-smartphone';

    let {
        filters,
        overview,
        dailySeries,
        wahanaBreakdown,
        recentTransactions,
        openShifts,
        devices,
    }: {
        filters: { period: string; from: string; to: string; pos_device_id: string };
        overview: Record<string, number>;
        dailySeries: Array<{ date: string; play_revenue: number; topup_volume: number; card_fee_revenue: number; tx_count: number }>;
        wahanaBreakdown: Array<{ wahana_code: string; wahana_name: string; tx_count: number; guest_count: number; gross_revenue: number }>;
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

    const exportQuery = $derived.by(() => {
        const params = new URLSearchParams({ period });
        if (period === 'custom') {
            params.set('from', from);
            params.set('to', to);
        }
        if (deviceId) params.set('pos_device_id', deviceId);
        return params.toString();
    });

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
            primary: d.play_revenue,
            secondary: d.topup_volume,
        }))
    );

    const txSpark = $derived(dailySeries.map((d) => d.tx_count));
    const playSpark = $derived(dailySeries.map((d) => d.play_revenue));
    const topupSpark = $derived(dailySeries.map((d) => d.topup_volume));
</script>

<AppShell
    title="Ringkasan Operasional"
    subtitle="Mode pantau owner · Seluruh transaksi diproses melalui terminal Flutter POS (WIB)"
>
    {#snippet actions()}
        <ShadcnSelect
            id="dash-device"
            bind:value={deviceId}
            options={deviceOptions}
            onValueChange={() => applyFilters()}
            class="w-full sm:w-44"
        />

        <Button variant="outline" href={`/reports/export/pdf?${exportQuery}`} class="min-h-[40px] gap-2">
            <FileText class="size-4" aria-hidden="true" />
            <span>Export PDF</span>
        </Button>

        <Button variant="outline" href={`/reports/export/excel?${exportQuery}`} class="min-h-[40px] gap-2">
            <FileSpreadsheet class="size-4" aria-hidden="true" />
            <span>Export Excel</span>
        </Button>
    {/snippet}

    <!-- Period Segmented Pills (KostPOS rhythm) -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex items-center gap-1 rounded-full bg-muted p-1" role="group" aria-label="Pilih periode laporan">
                {#each periodPills as pill}
                    <button
                        type="button"
                        onclick={() => selectPeriod(pill.value)}
                        aria-pressed={period === pill.value}
                        class="min-h-[34px] rounded-full px-4 text-xs font-medium transition-colors {period === pill.value
                            ? 'bg-[#181e2c] text-white shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'}"
                    >
                        {pill.label}
                    </button>
                {/each}
            </div>

            {#if period === 'custom'}
                <div class="flex flex-wrap items-center gap-2">
                    <ShadcnDatePicker id="dash-from" bind:value={from} class="w-40" />
                    <ShadcnDatePicker id="dash-to" bind:value={to} class="w-40" />
                    <Button type="button" size="sm" onclick={() => applyFilters('custom')} class="min-h-[40px]">
                        Terapkan
                    </Button>
                </div>
            {/if}
        </div>

        <div class="inline-flex items-center gap-2 rounded-full border border-border bg-card px-3 py-1.5 text-xs text-muted-foreground">
            <MonitorSmartphone class="size-3.5 text-[#1d69d4]" aria-hidden="true" />
            <span>{activeDevicesCount} / {devices.length} terminal POS aktif</span>
        </div>
    </div>

    <!-- Row 1: 3 Primary KPI Cards -->
    <section aria-label="Metrik Keuangan Utama" class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <StatCard
            label="Total Transaksi"
            value={formatNumber(overview.tx_count)}
            hint={`${formatNumber(overview.play_count)} main · Rata-rata ${formatIdr(overview.average_play_value)}`}
            tone="blue"
            sparkline={txSpark}
        >
            {#snippet icon()}
                <Activity class="size-4" />
            {/snippet}
        </StatCard>

        <StatCard
            label="Pendapatan Bermain Bersih"
            value={formatIdr(overview.net_play_revenue)}
            hint={`Kotor ${formatIdr(overview.gross_play_revenue)} · Refund ${formatIdr(overview.refund_total)}`}
            tone="purple"
            sparkline={playSpark}
        >
            {#snippet icon()}
                <TrendingUp class="size-4" />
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
                <Wallet class="size-4" />
            {/snippet}
        </StatCard>
    </section>

    <!-- Row 2: Payment Breakdown (4 cols) + Revenue Chart (8 cols) -->
    <section class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <Card.Root class="rounded-xl border border-border bg-card shadow-[0_1px_3px_rgba(15,23,42,0.06)] ring-0 lg:col-span-4">
            <Card.Header class="pb-3">
                <Card.Title class="text-sm font-semibold">Ringkasan Pembayaran &amp; Kas</Card.Title>
                <Card.Description class="text-xs">Penerimaan top-up &amp; biaya kartu pada periode terpilih</Card.Description>
            </Card.Header>
            <Card.Content class="flex min-h-[260px] flex-col justify-between gap-4">
                {#if !hasPaymentData}
                    <div class="flex flex-1 flex-col items-center justify-center py-6 text-center">
                        <div class="mb-3 flex size-14 items-center justify-center rounded-full bg-muted text-muted-foreground">
                            <Wallet class="size-6" aria-hidden="true" />
                        </div>
                        <p class="text-sm font-semibold text-foreground">Belum ada data metode pembayaran</p>
                        <p class="mt-1 max-w-[240px] text-xs text-muted-foreground">
                            Data akan muncul otomatis setelah transaksi masuk dari Flutter POS.
                        </p>
                    </div>
                {:else}
                    <div class="space-y-4">
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-foreground">Tunai Kasir</span>
                                <span class="font-money font-semibold text-foreground">{formatIdr(overview.cash_collected)}</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                                <div class="h-full rounded-full bg-[#1d69d4]" style="width: {cashShare}%"></div>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-foreground">Non-Tunai (QRIS / EDC)</span>
                                <span class="font-money font-semibold text-foreground">{formatIdr(overview.noncash_collected)}</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                                <div class="h-full rounded-full bg-[#10b981]" style="width: {noncashShare}%"></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 border-t border-border pt-4 text-xs">
                            <div class="rounded-lg bg-muted/60 p-3">
                                <p class="text-muted-foreground">Volume Top-Up</p>
                                <p class="font-money mt-1 text-sm font-bold text-foreground">{formatIdr(overview.topup_volume)}</p>
                                <p class="text-[11px] text-muted-foreground">{formatNumber(overview.topup_count)}x transaksi</p>
                            </div>
                            <div class="rounded-lg bg-muted/60 p-3">
                                <p class="text-muted-foreground">Biaya Kartu</p>
                                <p class="font-money mt-1 text-sm font-bold text-foreground">{formatIdr(overview.card_fee_revenue)}</p>
                                <p class="text-[11px] text-muted-foreground">Baru &amp; pengganti</p>
                            </div>
                        </div>
                    </div>
                {/if}
            </Card.Content>
        </Card.Root>

        <Card.Root class="rounded-xl border border-border bg-card shadow-[0_1px_3px_rgba(15,23,42,0.06)] ring-0 lg:col-span-8">
            <Card.Header class="flex flex-row items-start justify-between gap-2 pb-3">
                <div class="space-y-0.5">
                    <Card.Title class="text-sm font-semibold">Grafik Pendapatan &amp; Top-Up</Card.Title>
                    <Card.Description class="text-xs">
                        Pendapatan bermain diakui saat tap wahana; top-up dicatat sebagai kewajiban wallet.
                    </Card.Description>
                </div>
                <Button variant="link" size="sm" href="/reports" class="h-auto shrink-0 p-0 text-xs text-[#12417c]">
                    Lihat Laporan
                </Button>
            </Card.Header>
            <Card.Content>
                <SvgBarChart
                    title="Grafik Pendapatan Bermain vs Top-Up (WIB)"
                    primaryLabel="Pendapatan Bermain"
                    secondaryLabel="Volume Top-Up"
                    items={chartItems}
                />
            </Card.Content>
        </Card.Root>
    </section>

    <DashboardActivitySection {wahanaBreakdown} {openShifts} {recentTransactions} />
</AppShell>
