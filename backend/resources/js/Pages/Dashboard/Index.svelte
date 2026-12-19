<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AppShell from '@/components/AppShell.svelte';
    import StatCard from '@/components/StatCard.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import SvgBarChart from '@/components/SvgBarChart.svelte';
    import ShadcnSelect from '@/components/ShadcnSelect.svelte';
    import ShadcnDatePicker from '@/components/ShadcnDatePicker.svelte';
    import * as Card from '@/components/ui/card';
    import * as Table from '@/components/ui/table';
    import { Button } from '@/components/ui/button';
    import { Badge } from '@/components/ui/badge';
    import { formatIdr, formatNumber, txTypeLabel } from '$lib/format';
    import Activity from '@lucide/svelte/icons/activity';
    import ArrowUpDown from '@lucide/svelte/icons/arrow-up-down';
    import Wifi from '@lucide/svelte/icons/wifi';
    import FileText from '@lucide/svelte/icons/file-text';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import Plus from '@lucide/svelte/icons/plus';

    let {
        filters,
        overview,
        dailySeries,
        wahanaBreakdown,
        recentTransactions,
        openShifts,
        myOpenShift,
        devices,
    }: {
        filters: { period: string; from: string; to: string; pos_device_id: string };
        overview: Record<string, number>;
        dailySeries: Array<{ date: string; play_revenue: number; topup_volume: number; card_fee_revenue: number; tx_count: number }>;
        wahanaBreakdown: Array<{ wahana_code: string; wahana_name: string; tx_count: number; guest_count: number; gross_revenue: number }>;
        recentTransactions: Array<any>;
        openShifts: Array<any>;
        myOpenShift: any;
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

    function applyFilters(): void {
        router.get('/dashboard', {
            period,
            ...(period === 'custom' ? { from, to } : {}),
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

    const periodOptions = [
        { value: 'today', label: 'Hari Ini' },
        { value: 'yesterday', label: 'Kemarin' },
        { value: 'this_week', label: 'Minggu Ini' },
        { value: 'this_month', label: 'Bulan Ini' },
        { value: 'custom', label: 'Rentang Kustom' },
    ];

    const deviceOptions = $derived([
        { value: '', label: 'Semua Terminal' },
        ...devices.map((dev) => ({ value: dev.id, label: `${dev.device_code} - ${dev.name}` })),
    ]);

    const activeDevicesCount = $derived(devices.filter((d) => d.status === 'active').length);

    const chartItems = $derived(
        dailySeries.map((d) => ({
            label: d.date,
            primary: d.play_revenue,
            secondary: d.topup_volume,
        }))
    );
</script>

<AppShell title="Ringkasan Operasional" subtitle="Waktu tampil dalam Asia/Jakarta (WIB)">
    {#snippet actions()}
        <ShadcnSelect
            id="dash-period"
            bind:value={period}
            options={periodOptions}
            onValueChange={applyFilters}
            class="w-full sm:w-40"
        />

        {#if period === 'custom'}
            <ShadcnDatePicker id="dash-from" bind:value={from} class="w-full sm:w-40" />
            <ShadcnDatePicker id="dash-to" bind:value={to} class="w-full sm:w-40" />
            <Button type="button" variant="secondary" onclick={applyFilters} class="min-h-[44px]">Terapkan</Button>
        {/if}

        <ShadcnSelect
            id="dash-device"
            bind:value={deviceId}
            options={deviceOptions}
            onValueChange={applyFilters}
            class="w-full sm:w-44"
        />

        <Button variant="outline" href={`/reports/export/pdf?${exportQuery}`} class="min-h-[44px] gap-2">
            <FileText class="size-4" aria-hidden="true" />
            <span>Export PDF</span>
        </Button>

        <Button variant="outline" href={`/reports/export/excel?${exportQuery}`} class="min-h-[44px] gap-2">
            <FileSpreadsheet class="size-4" aria-hidden="true" />
            <span>Export Excel</span>
        </Button>

        <Button href={myOpenShift ? '/wallet' : '/shifts'} class="min-h-[44px] gap-1.5 bg-violet-600 text-white hover:bg-violet-700">
            <Plus class="size-4" aria-hidden="true" />
            <span>{myOpenShift ? 'Top-Up / Kasir' : 'Buka Shift Kasir'}</span>
        </Button>
    {/snippet}

    <!-- Row 1: 4 Primary KPI Cards -->
    <section aria-label="Metrik Keuangan Utama" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard
            label="Pendapatan Bermain Bersih"
            value={formatIdr(overview.net_play_revenue)}
            hint={`Kotor ${formatIdr(overview.gross_play_revenue)} | Refund ${formatIdr(overview.refund_total)}`}
            tone="default"
        />
        <StatCard
            label="Pendapatan Biaya Kartu"
            value={formatIdr(overview.card_fee_revenue)}
            hint="Penerbitan baru & penggantian"
            tone="revenue"
        />
        <StatCard
            label="Volume Top-Up (Kewajiban)"
            value={formatIdr(overview.topup_volume)}
            hint={`${formatNumber(overview.topup_count)}x top-up | Tunai ${formatIdr(overview.cash_collected)}`}
            tone="warning"
        />
        <StatCard
            label="Saldo Member Mengendap"
            value={formatIdr(overview.outstanding_wallet_liability)}
            hint={`${formatNumber(overview.active_members)} member aktif | ${formatNumber(overview.open_shifts_count)} shift`}
            tone={overview.refund_count > 0 ? 'danger' : 'liability'}
        />
    </section>

    <!-- Row 2: Stacked Telemetry Metrics (Left) + Vertical Column Chart (Right) -->
    <section class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div class="flex flex-col gap-4 lg:col-span-4">
            <Card.Root class="border-border bg-card shadow-none">
                <Card.Content class="flex items-center justify-between gap-4 p-4 sm:p-5">
                    <div class="min-w-0 space-y-1">
                        <p class="text-xs font-medium text-muted-foreground">Total Transaksi &amp; Main</p>
                        <p class="font-money text-2xl font-bold tracking-tight text-foreground">{formatNumber(overview.tx_count)}</p>
                        <p class="font-money text-xs text-muted-foreground">
                            {formatNumber(overview.play_count)} main | Avg {formatIdr(overview.average_play_value)}
                        </p>
                    </div>
                    <Activity class="size-5 shrink-0 text-violet-500" aria-hidden="true" />
                </Card.Content>
            </Card.Root>

            <Card.Root class="border-border bg-card shadow-none">
                <Card.Content class="flex items-center justify-between gap-4 p-4 sm:p-5">
                    <div class="min-w-0 space-y-1">
                        <p class="text-xs font-medium text-muted-foreground">Kas Tunai Kasir</p>
                        <p class="font-money text-2xl font-bold tracking-tight text-foreground">{formatIdr(overview.cash_collected)}</p>
                        <p class="font-money text-xs text-muted-foreground">
                            Non-tunai {formatIdr(overview.noncash_collected)}
                        </p>
                    </div>
                    <ArrowUpDown class="size-5 shrink-0 text-sky-500" aria-hidden="true" />
                </Card.Content>
            </Card.Root>

            <Card.Root class="border-border bg-card shadow-none">
                <Card.Content class="flex items-center justify-between gap-4 p-4 sm:p-5">
                    <div class="min-w-0 space-y-1">
                        <p class="text-xs font-medium text-muted-foreground">Terminal POS &amp; Wallet</p>
                        <p class="font-money text-2xl font-bold tracking-tight text-foreground">
                            {activeDevicesCount} / {devices.length} Aktif
                        </p>
                        <p class="font-money text-xs text-muted-foreground">
                            {formatNumber(overview.funded_wallets)} wallet terisi | {formatNumber(overview.new_members)} baru
                        </p>
                    </div>
                    <Wifi class="size-5 shrink-0 text-emerald-500" aria-hidden="true" />
                </Card.Content>
            </Card.Root>
        </div>

        <Card.Root class="border-border bg-card shadow-none lg:col-span-8">
            <Card.Header class="flex flex-row items-start justify-between gap-2 pb-3">
                <div class="space-y-0.5">
                    <Card.Title class="text-sm font-semibold">Tren Pendapatan Bermain vs Volume Top-Up</Card.Title>
                    <Card.Description class="text-xs">
                        Pendapatan bermain diakui saat tap wahana; top-up dicatat sebagai kewajiban wallet.
                    </Card.Description>
                </div>
                <Button variant="link" size="sm" href="/reports" class="h-auto shrink-0 p-0 text-xs text-violet-600 dark:text-violet-400">
                    Lihat Laporan
                </Button>
            </Card.Header>
            <Card.Content>
                <SvgBarChart
                    title="Tren Harian (WIB)"
                    primaryLabel="Pendapatan Bermain"
                    secondaryLabel="Volume Top-Up"
                    items={chartItems}
                />
            </Card.Content>
        </Card.Root>
    </section>

    <!-- Row 3: Wahana Performance & Open Shifts -->
    <section class="space-y-3">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-base font-semibold tracking-tight text-foreground">Kinerja Wahana &amp; Shift Aktif</h2>
            <div class="flex items-center gap-4">
                <Button variant="link" size="sm" href="/wahana" class="h-auto p-0 text-xs text-muted-foreground hover:text-foreground">
                    Kelola Wahana
                </Button>
                <Button variant="link" size="sm" href="/shifts" class="h-auto p-0 text-xs text-muted-foreground hover:text-foreground">
                    Kelola Shift
                </Button>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            <Card.Root class="border-border bg-card shadow-none">
                <Card.Header class="pb-3">
                    <Card.Title class="text-sm font-semibold">Kinerja per Wahana</Card.Title>
                    <Card.Description class="text-xs">Berdasarkan transaksi bermain pada periode terpilih</Card.Description>
                </Card.Header>
                <Card.Content>
                    {#if wahanaBreakdown.length === 0}
                        <EmptyState
                            title="Belum ada kunjungan wahana"
                            description="Transaksi tap wahana dari terminal POS akan tampil otomatis di sini."
                        />
                    {:else}
                        <div class="space-y-2.5">
                            {#each wahanaBreakdown as w}
                                <div class="flex items-center justify-between gap-3 rounded-lg border border-border bg-muted/15 p-3">
                                    <div class="min-w-0 space-y-1">
                                        <p class="truncate text-sm font-semibold text-foreground">{w.wahana_name}</p>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <Badge variant="outline" class="font-money text-[10px]">{w.wahana_code}</Badge>
                                            <Badge variant="secondary" class="text-[10px]">{formatNumber(w.guest_count)} pengunjung</Badge>
                                        </div>
                                    </div>
                                    <p class="font-money shrink-0 text-sm font-bold text-emerald-600 dark:text-emerald-400">
                                        {formatIdr(w.gross_revenue)}
                                    </p>
                                </div>
                            {/each}
                        </div>
                    {/if}
                </Card.Content>
            </Card.Root>

            <Card.Root class="border-border bg-card shadow-none">
                <Card.Header class="pb-3">
                    <Card.Title class="text-sm font-semibold">Shift Kasir Aktif</Card.Title>
                    <Card.Description class="text-xs">Kasir yang sedang membuka laci tunai saat ini</Card.Description>
                </Card.Header>
                <Card.Content>
                    {#if openShifts.length === 0}
                        <EmptyState title="Tidak ada shift terbuka" description="Kasir perlu membuka shift di menu Shift Kasir sebelum menerima top-up tunai.">
                            {#snippet action()}
                                <Button variant="outline" href="/shifts" class="min-h-[44px]">Kelola Shift</Button>
                            {/snippet}
                        </EmptyState>
                    {:else}
                        <div class="space-y-2.5">
                            {#each openShifts as s}
                                <div class="rounded-lg border border-border bg-muted/15 p-3 space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-money text-xs font-semibold text-foreground">{s.shift_number}</span>
                                        <Badge variant="outline" class="border-emerald-500/40 bg-emerald-500/15 text-emerald-700 dark:text-emerald-400">
                                            Aktif
                                        </Badge>
                                    </div>
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-sm font-medium">{s.cashier_name} · <span class="text-xs text-muted-foreground">{s.device_name} ({s.opened_at_wib} WIB)</span></p>
                                        <p class="font-money text-sm font-bold text-foreground">Kas: {formatIdr(s.expected_cash)}</p>
                                    </div>
                                </div>
                            {/each}
                        </div>
                    {/if}
                </Card.Content>
            </Card.Root>
        </div>
    </section>

    <!-- Row 4: Recent Transactions Table -->
    <section class="space-y-3">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-base font-semibold tracking-tight text-foreground">Transaksi Terbaru</h2>
            <Button variant="link" size="sm" href="/transactions" class="h-auto p-0 text-xs text-violet-600 dark:text-violet-400">
                Lihat Semua
            </Button>
        </div>

        <Card.Root class="border-border bg-card shadow-none">
            <Card.Content class="pt-6">
                {#if recentTransactions.length === 0}
                    <EmptyState title="Belum ada transaksi" description="Daftarkan member dan lakukan top-up atau tap wahana untuk melihat riwayat transaksi." />
                {:else}
                    <div class="space-y-3 sm:hidden">
                        {#each recentTransactions as tx}
                            <div class="rounded-lg border border-border p-3 space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-money text-xs font-semibold">{tx.transaction_number}</span>
                                    <Badge variant="secondary">{txTypeLabel(tx.type)}</Badge>
                                </div>
                                <p class="text-sm font-semibold">{tx.member_name}</p>
                                <div class="flex items-center justify-between text-xs text-muted-foreground">
                                    <span>{tx.transacted_at_wib} WIB</span>
                                    <span class="font-money text-sm font-bold text-foreground">{formatIdr(tx.total_amount)}</span>
                                </div>
                            </div>
                        {/each}
                    </div>

                    <div tabindex="0" role="region" aria-label="Tabel transaksi terbaru" class="hidden sm:block overflow-x-auto">
                        <Table.Root>
                            <Table.Header>
                                <Table.Row>
                                    <Table.Head>No. Transaksi</Table.Head>
                                    <Table.Head>Tipe</Table.Head>
                                    <Table.Head>Member</Table.Head>
                                    <Table.Head>Detail</Table.Head>
                                    <Table.Head>Waktu (WIB)</Table.Head>
                                    <Table.Head class="text-right">Nominal</Table.Head>
                                </Table.Row>
                            </Table.Header>
                            <Table.Body>
                                {#each recentTransactions as tx}
                                    <Table.Row>
                                        <Table.Cell class="font-money text-xs">{tx.transaction_number}</Table.Cell>
                                        <Table.Cell><Badge variant="secondary">{txTypeLabel(tx.type)}</Badge></Table.Cell>
                                        <Table.Cell class="font-medium">{tx.member_name}</Table.Cell>
                                        <Table.Cell class="text-xs text-muted-foreground">{tx.summary}</Table.Cell>
                                        <Table.Cell class="text-xs text-muted-foreground">{tx.transacted_at_wib}</Table.Cell>
                                        <Table.Cell class="font-money text-right font-semibold">{formatIdr(tx.total_amount)}</Table.Cell>
                                    </Table.Row>
                                {/each}
                            </Table.Body>
                        </Table.Root>
                    </div>
                {/if}
            </Card.Content>
        </Card.Root>
    </section>
</AppShell>
