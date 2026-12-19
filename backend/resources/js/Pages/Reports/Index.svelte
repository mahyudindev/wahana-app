<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AppShell from '@/components/AppShell.svelte';
    import StatCard from '@/components/StatCard.svelte';
    import SvgBarChart from '@/components/SvgBarChart.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import * as Card from '@/components/ui/card';
    import * as Table from '@/components/ui/table';
    import * as Tabs from '@/components/ui/tabs';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Badge } from '@/components/ui/badge';
    import { formatIdr, formatNumber, statusBadgeClass } from '$lib/format';
    import FileText from '@lucide/svelte/icons/file-text';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import Download from '@lucide/svelte/icons/download';

    let {
        filters,
        overview,
        dailySeries,
        wahanaBreakdown,
        hourlyTraffic,
        shifts,
        topMembers,
        devices,
        staffList,
        wahanaList,
    }: {
        filters: Record<string, string>;
        overview: Record<string, number>;
        dailySeries: Array<any>;
        wahanaBreakdown: Array<any>;
        hourlyTraffic: Array<any>;
        shifts: Array<any>;
        topMembers: Array<any>;
        devices: Array<any>;
        staffList: Array<any>;
        wahanaList: Array<any>;
    } = $props();

    let period = $state(filters.period ?? 'this_month');
    let from = $state(filters.from ?? '');
    let to = $state(filters.to ?? '');
    let deviceId = $state(filters.pos_device_id ?? '');
    let staffId = $state(filters.actor_user_id ?? '');
    let wahanaId = $state(filters.wahana_id ?? '');

    function applyFilters(): void {
        router.get('/reports', {
            period,
            ...(period === 'custom' ? { from, to } : {}),
            ...(deviceId ? { pos_device_id: deviceId } : {}),
            ...(staffId ? { actor_user_id: staffId } : {}),
            ...(wahanaId ? { wahana_id: wahanaId } : {}),
        }, { preserveState: true, replace: true });
    }

    const exportQuery = $derived.by(() => {
        const params = new URLSearchParams({ period });
        if (period === 'custom') {
            params.set('from', from);
            params.set('to', to);
        }
        if (deviceId) params.set('pos_device_id', deviceId);
        if (staffId) params.set('actor_user_id', staffId);
        if (wahanaId) params.set('wahana_id', wahanaId);
        return params.toString();
    });
</script>

<AppShell title="Laporan Keuangan & Analitik" subtitle="Pemisahan eksplisit antara Top-Up Liability, Play Revenue, dan Biaya Kartu">
    <Card.Root>
        <Card.Content class="p-4 space-y-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div class="space-y-1.5">
                    <Label for="rpt_period">Periode</Label>
                    <select id="rpt_period" bind:value={period} onchange={applyFilters} class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                        <option value="today">Hari Ini</option>
                        <option value="yesterday">Kemarin</option>
                        <option value="this_week">Minggu Ini</option>
                        <option value="this_month">Bulan Ini</option>
                        <option value="custom">Kustom</option>
                    </select>
                </div>
                {#if period === 'custom'}
                    <div class="space-y-1.5">
                        <Label for="rpt_from">Dari (WIB)</Label>
                        <Input id="rpt_from" type="date" bind:value={from} class="h-11" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="rpt_to">Sampai (WIB)</Label>
                        <Input id="rpt_to" type="date" bind:value={to} class="h-11" />
                    </div>
                {/if}
                <div class="space-y-1.5">
                    <Label for="rpt_device">Terminal POS</Label>
                    <select id="rpt_device" bind:value={deviceId} onchange={applyFilters} class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                        <option value="">Semua Terminal</option>
                        {#each devices as d}<option value={d.id}>{d.device_code} - {d.name}</option>{/each}
                    </select>
                </div>
                <div class="space-y-1.5">
                    <Label for="rpt_staff">Kasir / Operator</Label>
                    <select id="rpt_staff" bind:value={staffId} onchange={applyFilters} class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                        <option value="">Semua Staf</option>
                        {#each staffList as st}<option value={st.id}>{st.name}</option>{/each}
                    </select>
                </div>
                <div class="space-y-1.5">
                    <Label for="rpt_wahana">Wahana</Label>
                    <select id="rpt_wahana" bind:value={wahanaId} onchange={applyFilters} class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                        <option value="">Semua Wahana</option>
                        {#each wahanaList as w}<option value={w.id}>{w.name}</option>{/each}
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-border">
                <Button type="button" variant="secondary" onclick={applyFilters} class="min-h-[44px]">Terapkan Filter</Button>
                <div class="flex flex-wrap gap-2">
                    <Button variant="default" href={`/reports/export/pdf?${exportQuery}`} class="min-h-[44px] gap-2">
                        <FileText class="size-4" aria-hidden="true" />
                        <span>Download PDF</span>
                    </Button>
                    <Button variant="outline" href={`/reports/export/excel?${exportQuery}`} class="min-h-[44px] gap-2">
                        <FileSpreadsheet class="size-4" aria-hidden="true" />
                        <span>Download Excel (.xlsx)</span>
                    </Button>
                    <Button variant="outline" href={`/reports/export/csv?${exportQuery}`} class="min-h-[44px] gap-2">
                        <Download class="size-4" aria-hidden="true" />
                        <span>Download CSV</span>
                    </Button>
                </div>
            </div>
        </Card.Content>
    </Card.Root>

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Net Play Revenue" value={formatIdr(overview.net_play_revenue)} hint={`Gross ${formatIdr(overview.gross_play_revenue)}`} tone="revenue" />
        <StatCard label="Pendapatan Biaya Kartu" value={formatIdr(overview.card_fee_revenue)} hint="Kartu baru & pengganti" tone="revenue" />
        <StatCard label="Volume Top-Up (Liability)" value={formatIdr(overview.topup_volume)} hint={`Tunai ${formatIdr(overview.cash_collected)}`} tone="liability" />
        <StatCard label="Outstanding Liability" value={formatIdr(overview.outstanding_wallet_liability)} hint={`Selisih shift: ${formatIdr(overview.period_cash_variance)}`} tone="warning" />
    </section>

    <Tabs.Root value="daily" class="space-y-4">
        <Tabs.List class="flex h-auto flex-wrap justify-start gap-1">
            <Tabs.Trigger value="daily" class="min-h-[40px]">Pendapatan Harian</Tabs.Trigger>
            <Tabs.Trigger value="wahana" class="min-h-[40px]">Laporan Wahana</Tabs.Trigger>
            <Tabs.Trigger value="hourly" class="min-h-[40px]">Jam Ramai</Tabs.Trigger>
            <Tabs.Trigger value="shifts" class="min-h-[40px]">Shift &amp; Kasir</Tabs.Trigger>
            <Tabs.Trigger value="members" class="min-h-[40px]">Member Teraktif</Tabs.Trigger>
        </Tabs.List>

        <Tabs.Content value="daily">
            <Card.Root>
                <Card.Content class="pt-6 space-y-6">
                    <SvgBarChart
                        title="Pendapatan Bermain vs Top-Up Harian (WIB)"
                        primaryLabel="Play Revenue"
                        secondaryLabel="Top-Up Volume"
                        items={dailySeries.map((d) => ({ label: d.date, primary: d.play_revenue, secondary: d.topup_volume }))}
                    />
                    <div tabindex="0" role="region" aria-label="Tabel laporan harian" class="overflow-x-auto">
                        <Table.Root>
                            <Table.Header>
                                <Table.Row>
                                    <Table.Head>Tanggal (WIB)</Table.Head>
                                    <Table.Head class="text-right">Play Revenue</Table.Head>
                                    <Table.Head class="text-right">Refund</Table.Head>
                                    <Table.Head class="text-right">Net Play</Table.Head>
                                    <Table.Head class="text-right">Biaya Kartu</Table.Head>
                                    <Table.Head class="text-right">Volume Top-Up</Table.Head>
                                </Table.Row>
                            </Table.Header>
                            <Table.Body>
                                {#each dailySeries as d}
                                    <Table.Row>
                                        <Table.Cell class="font-money">{d.date}</Table.Cell>
                                        <Table.Cell class="font-money text-right">{formatIdr(d.play_revenue)}</Table.Cell>
                                        <Table.Cell class="font-money text-right">{formatIdr(d.refund_total)}</Table.Cell>
                                        <Table.Cell class="font-money text-right font-semibold">{formatIdr(d.net_play_revenue)}</Table.Cell>
                                        <Table.Cell class="font-money text-right">{formatIdr(d.card_fee_revenue)}</Table.Cell>
                                        <Table.Cell class="font-money text-right">{formatIdr(d.topup_volume)}</Table.Cell>
                                    </Table.Row>
                                {/each}
                            </Table.Body>
                        </Table.Root>
                    </div>
                </Card.Content>
            </Card.Root>
        </Tabs.Content>

        <Tabs.Content value="wahana">
            <Card.Root>
                <Card.Content class="pt-6">
                    {#if wahanaBreakdown.length === 0}
                        <EmptyState title="Belum ada transaksi wahana" description="Belum ada kunjungan wahana pada periode ini." />
                    {:else}
                        <div tabindex="0" role="region" aria-label="Laporan per wahana" class="overflow-x-auto">
                            <Table.Root>
                                <Table.Header>
                                    <Table.Row>
                                        <Table.Head>Kode</Table.Head>
                                        <Table.Head>Wahana</Table.Head>
                                        <Table.Head class="text-right">Transaksi</Table.Head>
                                        <Table.Head class="text-right">Pengunjung</Table.Head>
                                        <Table.Head class="text-right">Pendapatan</Table.Head>
                                    </Table.Row>
                                </Table.Header>
                                <Table.Body>
                                    {#each wahanaBreakdown as w}
                                        <Table.Row>
                                            <Table.Cell class="font-money text-xs">{w.wahana_code}</Table.Cell>
                                            <Table.Cell class="font-medium">{w.wahana_name}</Table.Cell>
                                            <Table.Cell class="font-money text-right">{formatNumber(w.tx_count)}</Table.Cell>
                                            <Table.Cell class="font-money text-right">{formatNumber(w.guest_count)}</Table.Cell>
                                            <Table.Cell class="font-money text-right font-semibold">{formatIdr(w.gross_revenue)}</Table.Cell>
                                        </Table.Row>
                                    {/each}
                                </Table.Body>
                            </Table.Root>
                        </div>
                    {/if}
                </Card.Content>
            </Card.Root>
        </Tabs.Content>

        <Tabs.Content value="hourly">
            <Card.Root>
                <Card.Content class="pt-6">
                    <SvgBarChart
                        title="Pendapatan Bermain per Jam (WIB)"
                        primaryLabel="Pendapatan Bermain"
                        items={hourlyTraffic.map((h) => ({ label: `${h.hour} (${h.tx_count}x)`, primary: h.revenue }))}
                    />
                </Card.Content>
            </Card.Root>
        </Tabs.Content>

        <Tabs.Content value="shifts">
            <Card.Root>
                <Card.Content class="pt-6">
                    <div tabindex="0" role="region" aria-label="Laporan shift kasir" class="overflow-x-auto">
                        <Table.Root>
                            <Table.Header>
                                <Table.Row>
                                    <Table.Head>No. Shift</Table.Head>
                                    <Table.Head>Kasir</Table.Head>
                                    <Table.Head>Status</Table.Head>
                                    <Table.Head class="text-right">Top-Up Tunai</Table.Head>
                                    <Table.Head class="text-right">Biaya Kartu Tunai</Table.Head>
                                    <Table.Head class="text-right">Selisih Kas</Table.Head>
                                </Table.Row>
                            </Table.Header>
                            <Table.Body>
                                {#each shifts as s}
                                    <Table.Row>
                                        <Table.Cell class="font-money text-xs">{s.shift_number}</Table.Cell>
                                        <Table.Cell>{s.cashier_name}</Table.Cell>
                                        <Table.Cell><Badge class={statusBadgeClass(s.status)}>{s.status}</Badge></Table.Cell>
                                        <Table.Cell class="font-money text-right">{formatIdr(s.cash_topup_total)}</Table.Cell>
                                        <Table.Cell class="font-money text-right">{formatIdr(s.card_fee_cash_total)}</Table.Cell>
                                        <Table.Cell class="font-money text-right">{s.cash_variance !== null ? formatIdr(s.cash_variance) : '-'}</Table.Cell>
                                    </Table.Row>
                                {/each}
                            </Table.Body>
                        </Table.Root>
                    </div>
                </Card.Content>
            </Card.Root>
        </Tabs.Content>

        <Tabs.Content value="members">
            <Card.Root>
                <Card.Content class="pt-6">
                    {#if topMembers.length === 0}
                        <EmptyState title="Belum ada data member bermain" description="Data member dengan transaksi bermain akan tampil di sini." />
                    {:else}
                        <div tabindex="0" role="region" aria-label="Daftar member teraktif" class="overflow-x-auto">
                            <Table.Root>
                                <Table.Header>
                                    <Table.Row>
                                        <Table.Head>Kode Member</Table.Head>
                                        <Table.Head>Nama</Table.Head>
                                        <Table.Head>No. HP (Masked)</Table.Head>
                                        <Table.Head class="text-right">Jumlah Main</Table.Head>
                                        <Table.Head class="text-right">Total Belanja</Table.Head>
                                    </Table.Row>
                                </Table.Header>
                                <Table.Body>
                                    {#each topMembers as m}
                                        <Table.Row>
                                            <Table.Cell class="font-money text-xs">{m.member_code}</Table.Cell>
                                            <Table.Cell>{m.full_name}</Table.Cell>
                                            <Table.Cell class="font-money text-xs">{m.masked_phone}</Table.Cell>
                                            <Table.Cell class="font-money text-right">{formatNumber(m.play_count)}</Table.Cell>
                                            <Table.Cell class="font-money text-right font-semibold">{formatIdr(m.total_spent)}</Table.Cell>
                                        </Table.Row>
                                    {/each}
                                </Table.Body>
                            </Table.Root>
                        </div>
                    {/if}
                </Card.Content>
            </Card.Root>
        </Tabs.Content>
    </Tabs.Root>
</AppShell>
