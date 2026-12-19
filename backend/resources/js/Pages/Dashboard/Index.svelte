<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AppShell from '@/components/AppShell.svelte';
    import StatCard from '@/components/StatCard.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import SvgBarChart from '@/components/SvgBarChart.svelte';
    import * as Card from '@/components/ui/card';
    import * as Table from '@/components/ui/table';
    import { Button } from '@/components/ui/button';
    import { Badge } from '@/components/ui/badge';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { formatIdr, formatNumber, txTypeLabel } from '$lib/format';
    import Wallet from '@lucide/svelte/icons/wallet';
    import Ticket from '@lucide/svelte/icons/ticket';
    import CreditCard from '@lucide/svelte/icons/credit-card';
    import Clock from '@lucide/svelte/icons/clock';
    import FileText from '@lucide/svelte/icons/file-text';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';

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

    const chartItems = $derived(
        dailySeries.map((d) => ({
            label: d.date,
            primary: d.play_revenue,
            secondary: d.topup_volume,
        }))
    );
</script>

<AppShell title="Ringkasan Operasional" subtitle="Waktu tampil dalam Asia/Jakarta (WIB)">
    <!-- Filter & Quick Actions Bar -->
    <Card.Root>
        <Card.Content class="p-4">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end">
                    <div class="space-y-1.5">
                        <Label for="dash-period">Periode</Label>
                        <select
                            id="dash-period"
                            bind:value={period}
                            onchange={applyFilters}
                            class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm sm:w-40"
                        >
                            <option value="today">Hari Ini</option>
                            <option value="yesterday">Kemarin</option>
                            <option value="this_week">Minggu Ini</option>
                            <option value="this_month">Bulan Ini</option>
                            <option value="custom">Rentang Kustom</option>
                        </select>
                    </div>

                    {#if period === 'custom'}
                        <div class="space-y-1.5">
                            <Label for="dash-from">Dari</Label>
                            <Input id="dash-from" type="date" bind:value={from} class="h-11" />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="dash-to">Sampai</Label>
                            <Input id="dash-to" type="date" bind:value={to} class="h-11" />
                        </div>
                    {/if}

                    <div class="space-y-1.5">
                        <Label for="dash-device">Terminal POS</Label>
                        <select
                            id="dash-device"
                            bind:value={deviceId}
                            onchange={applyFilters}
                            class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm sm:w-48"
                        >
                            <option value="">Semua Terminal</option>
                            {#each devices as dev}
                                <option value={dev.id}>{dev.device_code} - {dev.name}</option>
                            {/each}
                        </select>
                    </div>

                    {#if period === 'custom'}
                        <Button type="button" onclick={applyFilters} class="min-h-[44px]">Terapkan</Button>
                    {/if}
                </div>

                <div class="flex flex-wrap gap-2">
                    <Button variant="outline" href={`/reports/export/pdf?${exportQuery}`} class="min-h-[44px] gap-2">
                        <FileText class="size-4" aria-hidden="true" />
                        <span>Export PDF</span>
                    </Button>
                    <Button variant="outline" href={`/reports/export/excel?${exportQuery}`} class="min-h-[44px] gap-2">
                        <FileSpreadsheet class="size-4" aria-hidden="true" />
                        <span>Export Excel</span>
                    </Button>
                    <Button href={myOpenShift ? '/wallet' : '/shifts'} class="min-h-[44px]">
                        {myOpenShift ? 'Top-Up / Kasir' : 'Buka Shift Kasir'}
                    </Button>
                </div>
            </div>
        </Card.Content>
    </Card.Root>

    <!-- Primary Revenue & Liability Separation -->
    <section aria-label="Metrik Keuangan Utama" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard
            label="Pendapatan Bermain Bersih"
            value={formatIdr(overview.net_play_revenue)}
            hint={`Kotor ${formatIdr(overview.gross_play_revenue)} | Refund ${formatIdr(overview.refund_total)}`}
            tone="revenue"
        >
            {#snippet icon()}<Ticket class="size-5" />{/snippet}
        </StatCard>

        <StatCard
            label="Pendapatan Biaya Kartu"
            value={formatIdr(overview.card_fee_revenue)}
            hint="Penerbitan kartu baru & ganti kartu hilang"
            tone="revenue"
        >
            {#snippet icon()}<CreditCard class="size-5" />{/snippet}
        </StatCard>

        <StatCard
            label="Volume Top-Up (Kewajiban)"
            value={formatIdr(overview.topup_volume)}
            hint={`${formatNumber(overview.topup_count)}x top-up | Tunai ${formatIdr(overview.cash_collected)}`}
            tone="liability"
        >
            {#snippet icon()}<Wallet class="size-5" />{/snippet}
        </StatCard>

        <StatCard
            label="Saldo Member Mengendap"
            value={formatIdr(overview.outstanding_wallet_liability)}
            hint={`${formatNumber(overview.active_members)} member aktif | ${formatNumber(overview.open_shifts_count)} shift terbuka`}
            tone="warning"
        >
            {#snippet icon()}<Clock class="size-5" />{/snippet}
        </StatCard>
    </section>

    <!-- Chart + Wahana Split -->
    <section class="grid grid-cols-1 gap-6 xl:grid-cols-5">
        <Card.Root class="xl:col-span-3">
            <Card.Header>
                <Card.Title>Perbandingan Pendapatan Bermain vs Volume Top-Up per Hari</Card.Title>
                <Card.Description>Top-up dicatat sebagai pendanaan saldo wallet, sedangkan pendapatan bermain diakui saat tap wahana.</Card.Description>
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

        <Card.Root class="xl:col-span-2">
            <Card.Header>
                <Card.Title>Kinerja per Wahana</Card.Title>
                <Card.Description>Berdasarkan transaksi bermain pada periode terpilih</Card.Description>
            </Card.Header>
            <Card.Content>
                {#if wahanaBreakdown.length === 0}
                    <EmptyState
                        title="Belum ada kunjungan wahana"
                        description="Transaksi tap wahana dari terminal POS akan tampil otomatis di sini."
                    />
                {:else}
                    <div class="space-y-3">
                        {#each wahanaBreakdown as w}
                            <div class="flex items-center justify-between gap-3 rounded-lg border border-border p-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-foreground">{w.wahana_name}</p>
                                    <p class="text-xs text-muted-foreground">{w.wahana_code} | {formatNumber(w.guest_count)} pengunjung</p>
                                </div>
                                <p class="font-money shrink-0 text-sm font-bold text-teal-700 dark:text-teal-300">
                                    {formatIdr(w.gross_revenue)}
                                </p>
                            </div>
                        {/each}
                    </div>
                {/if}
            </Card.Content>
        </Card.Root>
    </section>

    <!-- Open Shifts & Recent Transactions -->
    <section class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <Card.Root>
            <Card.Header>
                <Card.Title>Shift Kasir Aktif</Card.Title>
                <Card.Description>Kasir yang sedang membuka laci tunai</Card.Description>
            </Card.Header>
            <Card.Content>
                {#if openShifts.length === 0}
                    <EmptyState title="Tidak ada shift terbuka" description="Kasir perlu membuka shift di menu Shift Kasir sebelum menerima top-up tunai.">
                        {#snippet action()}
                            <Button variant="outline" href="/shifts" class="min-h-[44px]">Kelola Shift</Button>
                        {/snippet}
                    </EmptyState>
                {:else}
                    <div class="space-y-3">
                        {#each openShifts as s}
                            <div class="rounded-lg border border-border p-3 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-money text-xs font-semibold">{s.shift_number}</span>
                                    <Badge class="bg-emerald-700 text-white">Aktif</Badge>
                                </div>
                                <p class="text-sm font-semibold">{s.cashier_name}</p>
                                <p class="text-xs text-muted-foreground">{s.device_name} | Buka {s.opened_at_wib} WIB</p>
                                <p class="font-money text-sm font-bold text-foreground">Kas laci: {formatIdr(s.expected_cash)}</p>
                            </div>
                        {/each}
                    </div>
                {/if}
            </Card.Content>
        </Card.Root>

        <Card.Root class="xl:col-span-2">
            <Card.Header class="flex flex-row items-center justify-between gap-2">
                <div>
                    <Card.Title>Transaksi Terbaru</Card.Title>
                    <Card.Description>8 aktivitas terakhir di seluruh terminal</Card.Description>
                </div>
                <Button variant="outline" href="/transactions" class="min-h-[44px]">Lihat Semua</Button>
            </Card.Header>
            <Card.Content>
                {#if recentTransactions.length === 0}
                    <EmptyState title="Belum ada transaksi" description="Daftarkan member dan lakukan top-up atau tap wahana untuk melihat riwayat transaksi." />
                {:else}
                    <!-- Mobile Cards -->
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

                    <!-- Desktop Table -->
                    <div tabindex="0" role="region" aria-label="Tabel transaksi terbaru" class="hidden sm:block overflow-x-auto">
                        <Table.Root>
                            <Table.Header>
                                <Table.Row>
                                    <Table.Head>No. Transaksi</Table.Head>
                                    <Table.Head>Tipe</Table.Head>
                                    <Table.Head>Member</Table.Head>
                                    <Table.Head>Waktu (WIB)</Table.Head>
                                    <Table.Head class="text-right">Nominal</Table.Head>
                                </Table.Row>
                            </Table.Header>
                            <Table.Body>
                                {#each recentTransactions as tx}
                                    <Table.Row>
                                        <Table.Cell class="font-money text-xs">{tx.transaction_number}</Table.Cell>
                                        <Table.Cell><Badge variant="secondary">{txTypeLabel(tx.type)}</Badge></Table.Cell>
                                        <Table.Cell>{tx.member_name}</Table.Cell>
                                        <Table.Cell class="text-muted-foreground">{tx.transacted_at_wib}</Table.Cell>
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
