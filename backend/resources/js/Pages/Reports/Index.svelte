<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AppShell from '@/components/AppShell.svelte';
    import StatCard from '@/components/StatCard.svelte';
    import SvgBarChart from '@/components/SvgBarChart.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import ShadcnSelect from '@/components/ShadcnSelect.svelte';
    import ShadcnDatePicker from '@/components/ShadcnDatePicker.svelte';
    import * as Card from '@/components/ui/card';
    import * as Table from '@/components/ui/table';
    import * as Tabs from '@/components/ui/tabs';
    import { Button } from '@/components/ui/button';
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

    const periodOptions = [
        { value: 'today', label: 'Hari Ini' },
        { value: 'yesterday', label: 'Kemarin' },
        { value: 'this_week', label: 'Minggu Ini' },
        { value: 'this_month', label: 'Bulan Ini' },
        { value: 'custom', label: 'Kustom' },
    ];
    const deviceOptions = $derived([
        { value: '', label: 'Semua Terminal' },
        ...devices.map((d) => ({ value: d.id, label: `${d.device_code} - ${d.name}` })),
    ]);
    const staffOptions = $derived([
        { value: '', label: 'Semua Staf' },
        ...staffList.map((st) => ({ value: st.id, label: st.name })),
    ]);
    const wahanaOptions = $derived([
        { value: '', label: 'Semua Wahana' },
        ...wahanaList.map((w) => ({ value: w.id, label: w.name })),
    ]);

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
        <Card.Content>
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto sm:flex-wrap sm:items-end">
                    <div class="space-y-1 sm:w-28 xl:w-32">
                        <Label for="rpt_period" class="text-xs">Periode</Label>
                        <ShadcnSelect id="rpt_period" bind:value={period} options={periodOptions} onValueChange={applyFilters} />
                    </div>
                    {#if period === 'custom'}
                        <div class="space-y-1 sm:w-36">
                            <Label for="rpt_from" class="text-xs">Dari (WIB)</Label>
                            <ShadcnDatePicker id="rpt_from" bind:value={from} />
                        </div>
                        <div class="space-y-1 sm:w-36">
                            <Label for="rpt_to" class="text-xs">Sampai (WIB)</Label>
                            <ShadcnDatePicker id="rpt_to" bind:value={to} />
                        </div>
                    {/if}
                    <div class="space-y-1 sm:w-36 xl:w-40">
                        <Label for="rpt_device" class="text-xs">Terminal POS</Label>
                        <ShadcnSelect id="rpt_device" bind:value={deviceId} options={deviceOptions} onValueChange={applyFilters} />
                    </div>
                    <div class="space-y-1 sm:w-32 xl:w-36">
                        <Label for="rpt_staff" class="text-xs">Kasir / Operator</Label>
                        <ShadcnSelect id="rpt_staff" bind:value={staffId} options={staffOptions} onValueChange={applyFilters} />
                    </div>
                    <div class="space-y-1 sm:w-36 xl:w-40">
                        <Label for="rpt_wahana" class="text-xs">Wahana</Label>
                        <ShadcnSelect id="rpt_wahana" bind:value={wahanaId} options={wahanaOptions} onValueChange={applyFilters} />
                    </div>
                    {#if period === 'custom'}
                        <Button type="button" variant="secondary" onclick={applyFilters} class="col-span-2 sm:col-span-1">
                            Terapkan
                        </Button>
                    {/if}
                </div>

                <div class="flex w-full flex-wrap items-center gap-1.5 sm:ms-auto sm:w-auto">
                    <Button
                        variant="default"
                        href={`/reports/export/pdf?${exportQuery}`}
                        class="gap-1.5 bg-[#800020] px-2.5 text-xs text-white hover:bg-[#66001a]"
                    >
                        <FileText aria-hidden="true" />
                        <span>Download PDF</span>
                    </Button>
                    <Button
                        variant="default"
                        href={`/reports/export/excel?${exportQuery}`}
                        class="gap-1.5 bg-[#1d6f42] px-2.5 text-xs text-white hover:bg-[#165834]"
                    >
                        <FileSpreadsheet aria-hidden="true" />
                        <span>Download Excel (.xlsx)</span>
                    </Button>
                    <Button variant="outline" href={`/reports/export/csv?${exportQuery}`} class="gap-1.5 px-2.5 text-xs">
                        <Download aria-hidden="true" />
                        <span>Download CSV</span>
                    </Button>
                </div>
            </div>
        </Card.Content>
    </Card.Root>

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Net Play Revenue" value={formatIdr(overview.net_play_revenue)} hint={`Gross ${formatIdr(overview.gross_play_revenue)}`} tone="revenue" />
        <StatCard label="Pendapatan Biaya Kartu" value={formatIdr(overview.card_fee_revenue)} hint="Kartu baru & pengganti" tone="revenue" />
        <StatCard label="Volume Top-Up (Liability)" value={formatIdr(overview.topup_volume)} hint={`Tunai ${formatIdr(overview.cash_collected)}`} tone="liability" />
        <StatCard label="Outstanding Liability" value={formatIdr(overview.outstanding_wallet_liability)} hint={`Selisih shift: ${formatIdr(overview.period_cash_variance)}`} tone="warning" />
    </section>

    <Tabs.Root value="daily" class="space-y-4">
        <Tabs.List class="flex h-auto w-full flex-wrap justify-start gap-1.5 sm:w-fit">
            <Tabs.Trigger value="daily">Pendapatan Harian</Tabs.Trigger>
            <Tabs.Trigger value="wahana">Laporan Wahana</Tabs.Trigger>
            <Tabs.Trigger value="hourly">Jam Ramai</Tabs.Trigger>
            <Tabs.Trigger value="shifts">Shift &amp; Kasir</Tabs.Trigger>
            <Tabs.Trigger value="members">Member Teraktif</Tabs.Trigger>
        </Tabs.List>

        <Tabs.Content value="daily">
            <Card.Root>
                <Card.Content class="space-y-4">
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
                <Card.Content>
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
                <Card.Content>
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
                <Card.Content>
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
                <Card.Content>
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
