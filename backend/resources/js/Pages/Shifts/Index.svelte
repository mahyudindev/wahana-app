<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AppShell from '@/components/AppShell.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import * as Card from '@/components/ui/card';
    import * as Table from '@/components/ui/table';
    import { Button } from '@/components/ui/button';
    import { Badge } from '@/components/ui/badge';
    import { formatIdr, formatNumber, statusBadgeClass } from '$lib/format';
    import Clock from '@lucide/svelte/icons/clock';
    import Smartphone from '@lucide/svelte/icons/smartphone';

    let {
        shifts,
        openCount,
        filters,
    }: {
        shifts: { data: Array<any>; links: Array<any> };
        openCount: number;
        filters: { status: string };
    } = $props();

    function filterStatus(status: string): void {
        router.get('/shifts', status ? { status } : {}, { preserveState: true, replace: true });
    }
</script>

<AppShell
    title="Pantau Shift Kasir"
    subtitle="Mode pantau (read-only) · Pembukaan & penutupan shift dilakukan di aplikasi Flutter POS"
>
    {#snippet actions()}
        <Badge variant="outline" class="border-[#bfdbfe] bg-[#eff6ff] px-3 py-1.5 text-xs font-medium text-[#12417c]">
            <Clock class="mr-1.5 size-3.5" aria-hidden="true" />
            {formatNumber(openCount)} Shift Aktif
        </Badge>
    {/snippet}

    <div class="flex items-center gap-2.5 rounded-xl border border-border bg-muted/40 px-4 py-3 text-xs text-muted-foreground">
        <Smartphone class="size-4 shrink-0 text-[#1d69d4]" aria-hidden="true" />
        <span>Dashboard owner bersifat read-only. Kasir membuka laci, menghitung setoran, dan menutup shift langsung dari terminal Flutter POS.</span>
    </div>

    <Card.Root class="rounded-xl border border-border bg-card shadow-[0_1px_3px_rgba(15,23,42,0.06)] ring-0">
        <Card.Header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <Card.Title class="text-sm font-semibold">Riwayat Shift &amp; Selisih Kas</Card.Title>
                <Card.Description class="text-xs">Rekonsiliasi uang kas sistem terhadap setoran fisik kasir</Card.Description>
            </div>
            <div class="inline-flex items-center gap-1 rounded-full bg-muted p-1" role="group" aria-label="Filter status shift">
                <button
                    type="button"
                    onclick={() => filterStatus('')}
                    aria-pressed={filters.status === ''}
                    class="min-h-[34px] rounded-full px-3.5 text-xs font-medium transition-colors {filters.status === ''
                        ? 'bg-[#181e2c] text-white shadow-xs'
                        : 'text-muted-foreground hover:text-foreground'}"
                >
                    Semua
                </button>
                <button
                    type="button"
                    onclick={() => filterStatus('open')}
                    aria-pressed={filters.status === 'open'}
                    class="min-h-[34px] rounded-full px-3.5 text-xs font-medium transition-colors {filters.status === 'open'
                        ? 'bg-[#181e2c] text-white shadow-xs'
                        : 'text-muted-foreground hover:text-foreground'}"
                >
                    Terbuka
                </button>
                <button
                    type="button"
                    onclick={() => filterStatus('closed')}
                    aria-pressed={filters.status === 'closed'}
                    class="min-h-[34px] rounded-full px-3.5 text-xs font-medium transition-colors {filters.status === 'closed'
                        ? 'bg-[#181e2c] text-white shadow-xs'
                        : 'text-muted-foreground hover:text-foreground'}"
                >
                    Ditutup
                </button>
            </div>
        </Card.Header>
        <Card.Content>
            {#if shifts.data.length === 0}
                <EmptyState
                    title="Belum ada catatan shift"
                    description="Riwayat buka dan tutup shift dari aplikasi Flutter POS akan tampil otomatis di sini."
                />
            {:else}
                <div class="space-y-3 sm:hidden">
                    {#each shifts.data as s}
                        <div class="space-y-2 rounded-lg border border-border p-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-money text-xs font-semibold">{s.shift_number}</span>
                                <Badge class={statusBadgeClass(s.status)}>{s.status === 'open' ? 'Terbuka' : 'Ditutup'}</Badge>
                            </div>
                            <p class="font-semibold">{s.cashier_name} ({s.device_name})</p>
                            <p class="text-xs text-muted-foreground">Buka: {s.opened_at_wib} WIB</p>
                            <div class="grid grid-cols-2 gap-2 pt-1 text-xs">
                                <div><span class="text-muted-foreground">Estimasi:</span> <span class="font-money font-semibold">{formatIdr(s.expected_cash ?? s.computed_expected_cash)}</span></div>
                                <div><span class="text-muted-foreground">Fisik:</span> <span class="font-money font-semibold">{s.actual_cash !== null ? formatIdr(s.actual_cash) : '-'}</span></div>
                            </div>
                        </div>
                    {/each}
                </div>

                <div tabindex="0" role="region" aria-label="Tabel shift kasir" class="hidden overflow-x-auto sm:block">
                    <Table.Root>
                        <Table.Header>
                            <Table.Row>
                                <Table.Head>No. Shift</Table.Head>
                                <Table.Head>Kasir</Table.Head>
                                <Table.Head>Status</Table.Head>
                                <Table.Head class="text-right">Modal Awal</Table.Head>
                                <Table.Head class="text-right">Top-Up Tunai</Table.Head>
                                <Table.Head class="text-right">Kas Sistem</Table.Head>
                                <Table.Head class="text-right">Kas Fisik</Table.Head>
                                <Table.Head class="text-right">Selisih</Table.Head>
                                <Table.Head class="text-right">Ditutup</Table.Head>
                            </Table.Row>
                        </Table.Header>
                        <Table.Body>
                            {#each shifts.data as s}
                                <Table.Row>
                                    <Table.Cell class="font-money text-xs">{s.shift_number}<div class="text-muted-foreground">{s.opened_at_wib}</div></Table.Cell>
                                    <Table.Cell>{s.cashier_name}<div class="text-xs text-muted-foreground">{s.device_name}</div></Table.Cell>
                                    <Table.Cell><Badge class={statusBadgeClass(s.status)}>{s.status === 'open' ? 'Terbuka' : 'Ditutup'}</Badge></Table.Cell>
                                    <Table.Cell class="font-money text-right">{formatIdr(s.opening_cash)}</Table.Cell>
                                    <Table.Cell class="font-money text-right">{formatIdr(s.cash_topup_total)}</Table.Cell>
                                    <Table.Cell class="font-money text-right font-semibold">{formatIdr(s.expected_cash ?? s.computed_expected_cash)}</Table.Cell>
                                    <Table.Cell class="font-money text-right">{s.actual_cash !== null ? formatIdr(s.actual_cash) : '-'}</Table.Cell>
                                    <Table.Cell class="font-money text-right font-semibold {s.cash_variance !== null && s.cash_variance < 0 ? 'text-destructive' : ''}">
                                        {s.cash_variance !== null ? formatIdr(s.cash_variance) : '-'}
                                    </Table.Cell>
                                    <Table.Cell class="text-right text-xs text-muted-foreground">{s.closed_at_wib ?? 'Berjalan'}</Table.Cell>
                                </Table.Row>
                            {/each}
                        </Table.Body>
                    </Table.Root>
                </div>
            {/if}
        </Card.Content>
    </Card.Root>
</AppShell>
