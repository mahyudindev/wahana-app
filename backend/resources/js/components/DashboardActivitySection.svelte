<script lang="ts">
    import EmptyState from '@/components/EmptyState.svelte';
    import * as Card from '@/components/ui/card';
    import * as Table from '@/components/ui/table';
    import { Button } from '@/components/ui/button';
    import { Badge } from '@/components/ui/badge';
    import { formatIdr, formatNumber, txTypeLabel } from '$lib/format';
    import TrendingUp from '@lucide/svelte/icons/trending-up';

    let {
        wahanaBreakdown,
        openShifts,
        recentTransactions,
    }: {
        wahanaBreakdown: Array<{ wahana_code: string; wahana_name: string; tx_count: number; guest_count: number; gross_revenue: number }>;
        openShifts: Array<any>;
        recentTransactions: Array<any>;
    } = $props();

    const topWahana = $derived(wahanaBreakdown.slice(0, 5));
    const topWahanaMax = $derived(Math.max(1, ...topWahana.map((w) => w.gross_revenue)));
</script>

<!-- Top 5 Wahana -->
<Card.Root class="rounded-xl border border-border bg-card shadow-[0_1px_2px_rgba(15,23,42,0.05)] ring-0">
    <Card.Header class="flex flex-row items-center justify-between gap-2 pb-1">
        <div class="flex items-center gap-2.5">
            <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#0b4487] text-white" aria-hidden="true">
                <TrendingUp class="size-3.5" />
            </div>
            <div class="space-y-0.5">
                <Card.Title class="text-[13px] font-semibold">Wahana Terlaris</Card.Title>
                <Card.Description class="text-[11px]">Top 5 wahana dengan pendapatan tertinggi pada periode terpilih</Card.Description>
            </div>
        </div>
        <Button variant="link" size="sm" href="/wahana" class="h-auto shrink-0 p-0 text-xs text-[#12417c]">
            Kelola Wahana
        </Button>
    </Card.Header>
    <Card.Content>
        {#if topWahana.length === 0}
            <EmptyState
                title="Belum ada kunjungan wahana"
                description="Transaksi tap wahana dari terminal Flutter POS akan tampil otomatis di sini."
            />
        {:else}
            <div class="space-y-2">
                {#each topWahana as w, idx}
                    {@const share = Math.max(4, Math.round((w.gross_revenue / topWahanaMax) * 100))}
                    <div class="space-y-1.5 rounded-lg border border-border/80 p-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex min-w-0 items-center gap-2">
                                <span class="font-money flex size-5 shrink-0 items-center justify-center rounded bg-muted text-[11px] font-bold text-foreground">
                                    {idx + 1}
                                </span>
                                <span class="truncate text-[13px] font-semibold text-foreground">{w.wahana_name}</span>
                                <Badge variant="outline" class="font-money hidden text-[10px] sm:inline-flex">{w.wahana_code}</Badge>
                                <Badge variant="secondary" class="text-[10px]">{formatNumber(w.guest_count)} pengunjung</Badge>
                            </div>
                            <span class="font-money shrink-0 text-[13px] font-bold text-foreground">{formatIdr(w.gross_revenue)}</span>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                            <div class="h-full rounded-full bg-[#1d69d4]" style="width: {share}%"></div>
                        </div>
                    </div>
                {/each}
            </div>
        {/if}
    </Card.Content>
</Card.Root>

<!-- Read-only Open Shifts & Recent POS Transactions -->
<section class="grid grid-cols-1 gap-3 lg:grid-cols-12">
    <Card.Root class="rounded-xl border border-border bg-card shadow-[0_1px_2px_rgba(15,23,42,0.05)] ring-0 lg:col-span-5">
        <Card.Header class="flex flex-row items-center justify-between gap-2 pb-1">
            <div class="space-y-0.5">
                <Card.Title class="text-[13px] font-semibold">Shift Kasir Aktif</Card.Title>
                <Card.Description class="text-[11px]">Status laci kasir yang sedang dibuka di Flutter POS</Card.Description>
            </div>
            <Button variant="link" size="sm" href="/shifts" class="h-auto shrink-0 p-0 text-xs text-[#12417c]">
                Pantau Shift
            </Button>
        </Card.Header>
        <Card.Content>
            {#if openShifts.length === 0}
                <EmptyState
                    title="Tidak ada shift terbuka"
                    description="Kasir membuka dan menutup shift langsung melalui aplikasi Flutter POS."
                />
            {:else}
                <div class="space-y-2">
                    {#each openShifts as s}
                        <div class="space-y-1 rounded-lg border border-border p-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-money text-xs font-semibold text-foreground">{s.shift_number}</span>
                                <Badge variant="outline" class="border-emerald-300 bg-emerald-50 text-[10px] text-emerald-700">Aktif</Badge>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-[13px] font-medium">
                                    {s.cashier_name} · <span class="text-[11px] text-muted-foreground">{s.device_name} ({s.opened_at_wib} WIB)</span>
                                </p>
                                <p class="font-money text-[13px] font-bold text-foreground">Kas: {formatIdr(s.expected_cash)}</p>
                            </div>
                        </div>
                    {/each}
                </div>
            {/if}
        </Card.Content>
    </Card.Root>

    <Card.Root class="rounded-xl border border-border bg-card shadow-[0_1px_2px_rgba(15,23,42,0.05)] ring-0 lg:col-span-7">
        <Card.Header class="flex flex-row items-center justify-between gap-2 pb-1">
            <div class="space-y-0.5">
                <Card.Title class="text-[13px] font-semibold">Transaksi Terbaru</Card.Title>
                <Card.Description class="text-[11px]">8 aktivitas terakhir dari seluruh terminal POS</Card.Description>
            </div>
            <Button variant="link" size="sm" href="/transactions" class="h-auto shrink-0 p-0 text-xs text-[#12417c]">
                Lihat Semua
            </Button>
        </Card.Header>
        <Card.Content>
            {#if recentTransactions.length === 0}
                <EmptyState
                    title="Belum ada transaksi"
                    description="Transaksi top-up dan tap wahana dari terminal Flutter POS akan tampil otomatis di sini."
                />
            {:else}
                <div class="space-y-2 sm:hidden">
                    {#each recentTransactions as tx}
                        <div class="space-y-1 rounded-lg border border-border p-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-money text-xs font-semibold">{tx.transaction_number}</span>
                                <Badge variant="secondary" class="text-[10px]">{txTypeLabel(tx.type)}</Badge>
                            </div>
                            <p class="text-[13px] font-semibold">{tx.member_name}</p>
                            <div class="flex items-center justify-between text-[11px] text-muted-foreground">
                                <span>{tx.transacted_at_wib} WIB</span>
                                <span class="font-money text-[13px] font-bold text-foreground">{formatIdr(tx.total_amount)}</span>
                            </div>
                        </div>
                    {/each}
                </div>

                <div tabindex="0" role="region" aria-label="Tabel transaksi terbaru" class="hidden overflow-x-auto sm:block">
                    <Table.Root>
                        <Table.Header>
                            <Table.Row>
                                <Table.Head>No. Transaksi</Table.Head>
                                <Table.Head>Tipe</Table.Head>
                                <Table.Head>Member</Table.Head>
                                <Table.Head>Waktu</Table.Head>
                                <Table.Head class="text-right">Nominal</Table.Head>
                            </Table.Row>
                        </Table.Header>
                        <Table.Body>
                            {#each recentTransactions as tx}
                                <Table.Row>
                                    <Table.Cell class="font-money text-xs">{tx.transaction_number}</Table.Cell>
                                    <Table.Cell><Badge variant="secondary">{txTypeLabel(tx.type)}</Badge></Table.Cell>
                                    <Table.Cell class="font-medium">{tx.member_name}</Table.Cell>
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
