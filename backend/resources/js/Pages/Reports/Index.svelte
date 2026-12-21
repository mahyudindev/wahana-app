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
    import { formatIdr, formatNumber, txTypeLabel } from '$lib/format';
    import FileText from '@lucide/svelte/icons/file-text';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import Download from '@lucide/svelte/icons/download';

    let {
        filters,
        overview,
        dailySeries,
        ticketBreakdown,
        expenseBreakdown,
        transactions,
        expenses,
        devices,
        ticketList,
        expenseCategories,
    }: {
        filters: Record<string, string>;
        overview: Record<string, number>;
        dailySeries: Array<any>;
        ticketBreakdown: Array<any>;
        expenseBreakdown: Array<any>;
        transactions: Array<any>;
        expenses: Array<any>;
        devices: Array<any>;
        ticketList: Array<any>;
        expenseCategories: Array<{ value: string; label: string }>;
    } = $props();

    let period = $state(filters.period ?? 'this_month');
    let from = $state(filters.from ?? '');
    let to = $state(filters.to ?? '');
    let deviceId = $state(filters.pos_device_id ?? '');
    let ticketTypeId = $state(filters.ticket_type_id ?? '');
    let expenseCategory = $state(filters.expense_category ?? '');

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
    const ticketOptions = $derived([
        { value: '', label: 'Semua Paket' },
        ...ticketList.map((t) => ({ value: t.id, label: t.name })),
    ]);
    const expenseCatOptions = $derived([
        { value: '', label: 'Semua Kategori' },
        ...expenseCategories,
    ]);

    function applyFilters(): void {
        router.get('/reports', {
            period,
            ...(period === 'custom' ? { from, to } : {}),
            ...(deviceId ? { pos_device_id: deviceId } : {}),
            ...(ticketTypeId ? { ticket_type_id: ticketTypeId } : {}),
            ...(expenseCategory ? { expense_category: expenseCategory } : {}),
        }, { preserveState: true, replace: true });
    }

    const exportQuery = $derived.by(() => {
        const params = new URLSearchParams({ period });
        if (period === 'custom') {
            params.set('from', from);
            params.set('to', to);
        }
        if (deviceId) params.set('pos_device_id', deviceId);
        if (ticketTypeId) params.set('ticket_type_id', ticketTypeId);
        if (expenseCategory) params.set('expense_category', expenseCategory);
        return params.toString();
    });
</script>

<AppShell title="Laporan Keuangan & Analitik" subtitle="Ringkasan pendapatan tiket masuk, pengeluaran operasional, dan laba bersih">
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
                    <div class="space-y-1 sm:w-36 xl:w-40">
                        <Label for="rpt_ticket" class="text-xs">Paket / Tiket</Label>
                        <ShadcnSelect id="rpt_ticket" bind:value={ticketTypeId} options={ticketOptions} onValueChange={applyFilters} />
                    </div>
                    <div class="col-span-2 space-y-1 sm:col-span-1 sm:w-36">
                        <Label for="rpt_exp_cat" class="text-xs">Kategori Beban</Label>
                        <ShadcnSelect id="rpt_exp_cat" bind:value={expenseCategory} options={expenseCatOptions} onValueChange={applyFilters} />
                    </div>
                    {#if period === 'custom'}
                        <Button type="button" variant="secondary" onclick={applyFilters} class="col-span-2 sm:col-span-1">
                            Terapkan
                        </Button>
                    {/if}
                </div>

                <div class="flex w-full flex-wrap items-center gap-1.5 sm:ms-auto sm:w-auto">
                    <Button variant="default" href={`/reports/export/pdf?${exportQuery}`} class="gap-1.5 bg-[#800020] px-2.5 text-xs text-white hover:bg-[#66001a]">
                        <FileText aria-hidden="true" />
                        <span>Download PDF</span>
                    </Button>
                    <Button variant="default" href={`/reports/export/excel?${exportQuery}`} class="gap-1.5 bg-[#1d6f42] px-2.5 text-xs text-white hover:bg-[#165834]">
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
        <StatCard label="Pendapatan Tiket Bersih" value={formatIdr(overview.net_ticket_revenue)} hint={`${formatNumber(overview.guest_count)} pengunjung · Kartu ${formatIdr(overview.card_fee_revenue)}`} tone="blue" />
        <StatCard label="Total Pengeluaran" value={formatIdr(overview.total_expenses)} hint={`${formatNumber(overview.expense_count)} catatan biaya`} tone="amber" />
        <StatCard label="Laba Bersih Operasional" value={formatIdr(overview.operating_net_income)} hint="Tiket bersih + biaya kartu − pengeluaran" tone={overview.operating_net_income < 0 ? 'danger' : 'emerald'} />
        <StatCard label="Saldo Wallet Mengendap" value={formatIdr(overview.outstanding_wallet_liability)} hint={`Top-Up periode ${formatIdr(overview.topup_volume)}`} tone="purple" />
    </section>

    <Tabs.Root value="summary" class="space-y-3">
        <Tabs.List class="flex h-auto w-full flex-wrap justify-start gap-1 sm:w-fit">
            <Tabs.Trigger value="summary">Ringkasan Laporan</Tabs.Trigger>
            <Tabs.Trigger value="transactions">Laporan Transaksi</Tabs.Trigger>
            <Tabs.Trigger value="expenses">Laporan Pengeluaran</Tabs.Trigger>
        </Tabs.List>

        <Tabs.Content value="summary" class="space-y-3">
            <Card.Root>
                <Card.Content class="space-y-4">
                    <SvgBarChart
                        title="Pendapatan Tiket vs Pengeluaran Harian (WIB)"
                        primaryLabel="Pendapatan Tiket"
                        secondaryLabel="Pengeluaran"
                        items={dailySeries.map((d) => ({ label: d.date, primary: d.ticket_revenue, secondary: d.expenses }))}
                    />
                    <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                        <div tabindex="0" role="region" aria-label="Ringkasan paket dan tiket" class="overflow-x-auto rounded-lg border border-border p-2.5">
                            <p class="mb-2 text-xs font-semibold text-foreground">Penjualan per Paket / Tiket</p>
                            {#if ticketBreakdown.length === 0}
                                <p class="py-4 text-center text-xs text-muted-foreground">Belum ada transaksi tiket masuk.</p>
                            {:else}
                                <Table.Root>
                                    <Table.Header>
                                        <Table.Row>
                                            <Table.Head>Paket / Tiket</Table.Head>
                                            <Table.Head class="text-right">Unit</Table.Head>
                                            <Table.Head class="text-right">Pengunjung</Table.Head>
                                            <Table.Head class="text-right">Pendapatan</Table.Head>
                                        </Table.Row>
                                    </Table.Header>
                                    <Table.Body>
                                        {#each ticketBreakdown as t}
                                            <Table.Row>
                                                <Table.Cell class="font-medium">{t.ticket_name}</Table.Cell>
                                                <Table.Cell class="font-money text-right">{formatNumber(t.qty_sold)}</Table.Cell>
                                                <Table.Cell class="font-money text-right">{formatNumber(t.guest_count)}</Table.Cell>
                                                <Table.Cell class="font-money text-right font-semibold">{formatIdr(t.gross_revenue)}</Table.Cell>
                                            </Table.Row>
                                        {/each}
                                    </Table.Body>
                                </Table.Root>
                            {/if}
                        </div>

                        <div tabindex="0" role="region" aria-label="Ringkasan kategori pengeluaran" class="overflow-x-auto rounded-lg border border-border p-2.5">
                            <p class="mb-2 text-xs font-semibold text-foreground">Pengeluaran per Kategori</p>
                            {#if expenseBreakdown.length === 0}
                                <p class="py-4 text-center text-xs text-muted-foreground">Belum ada pengeluaran pada periode ini.</p>
                            {:else}
                                <Table.Root>
                                    <Table.Header>
                                        <Table.Row>
                                            <Table.Head>Kategori</Table.Head>
                                            <Table.Head class="text-right">Jumlah</Table.Head>
                                            <Table.Head class="text-right">Total</Table.Head>
                                        </Table.Row>
                                    </Table.Header>
                                    <Table.Body>
                                        {#each expenseBreakdown as c}
                                            <Table.Row>
                                                <Table.Cell class="font-medium">{c.label}</Table.Cell>
                                                <Table.Cell class="font-money text-right">{formatNumber(c.expense_count)}</Table.Cell>
                                                <Table.Cell class="font-money text-right font-semibold text-red-700">{formatIdr(c.total_amount)}</Table.Cell>
                                            </Table.Row>
                                        {/each}
                                    </Table.Body>
                                </Table.Root>
                            {/if}
                        </div>
                    </div>
                </Card.Content>
            </Card.Root>
        </Tabs.Content>

        <Tabs.Content value="transactions">
            <Card.Root>
                <Card.Content>
                    {#if transactions.length === 0}
                        <EmptyState title="Belum ada transaksi" description="Belum ada data transaksi pada periode terpilih." />
                    {:else}
                        <div tabindex="0" role="region" aria-label="Tabel laporan transaksi" class="overflow-x-auto">
                            <Table.Root>
                                <Table.Header>
                                    <Table.Row>
                                        <Table.Head>No. Transaksi</Table.Head>
                                        <Table.Head>Waktu (WIB)</Table.Head>
                                        <Table.Head>Tipe</Table.Head>
                                        <Table.Head>Member</Table.Head>
                                        <Table.Head>Terminal</Table.Head>
                                        <Table.Head class="text-right">Nominal</Table.Head>
                                    </Table.Row>
                                </Table.Header>
                                <Table.Body>
                                    {#each transactions as tx}
                                        <Table.Row>
                                            <Table.Cell class="font-money text-xs">{tx.transaction_number}</Table.Cell>
                                            <Table.Cell class="text-xs text-muted-foreground">{tx.transacted_at_wib}</Table.Cell>
                                            <Table.Cell><Badge variant="secondary">{txTypeLabel(tx.type)}</Badge></Table.Cell>
                                            <Table.Cell>{tx.member_name}</Table.Cell>
                                            <Table.Cell class="text-xs text-muted-foreground">{tx.device_name}</Table.Cell>
                                            <Table.Cell class="font-money text-right font-semibold">{formatIdr(tx.total_amount)}</Table.Cell>
                                        </Table.Row>
                                    {/each}
                                </Table.Body>
                            </Table.Root>
                        </div>
                    {/if}
                </Card.Content>
            </Card.Root>
        </Tabs.Content>

        <Tabs.Content value="expenses">
            <Card.Root>
                <Card.Content>
                    {#if expenses.length === 0}
                        <EmptyState title="Belum ada pengeluaran" description="Catat biaya operasional melalui menu Pengeluaran." />
                    {:else}
                        <div tabindex="0" role="region" aria-label="Tabel laporan pengeluaran" class="overflow-x-auto">
                            <Table.Root>
                                <Table.Header>
                                    <Table.Row>
                                        <Table.Head>No. Pengeluaran</Table.Head>
                                        <Table.Head>Waktu (WIB)</Table.Head>
                                        <Table.Head>Kategori</Table.Head>
                                        <Table.Head>Judul</Table.Head>
                                        <Table.Head>Metode</Table.Head>
                                        <Table.Head class="text-right">Nominal</Table.Head>
                                    </Table.Row>
                                </Table.Header>
                                <Table.Body>
                                    {#each expenses as e}
                                        <Table.Row>
                                            <Table.Cell class="font-money text-xs">{e.expense_number}</Table.Cell>
                                            <Table.Cell class="text-xs text-muted-foreground">{e.spent_at_wib}</Table.Cell>
                                            <Table.Cell><Badge variant="secondary">{e.category_label}</Badge></Table.Cell>
                                            <Table.Cell class="font-medium">{e.title}</Table.Cell>
                                            <Table.Cell class="text-xs">{e.payment_method}</Table.Cell>
                                            <Table.Cell class="font-money text-right font-semibold text-red-700">{formatIdr(e.amount)}</Table.Cell>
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
