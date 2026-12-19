<script lang="ts">
    import { router, useForm } from '@inertiajs/svelte';
    import AppShell from '@/components/AppShell.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import * as Card from '@/components/ui/card';
    import * as Table from '@/components/ui/table';
    import * as Dialog from '@/components/ui/dialog';
    import { Button } from '@/components/ui/button';
    import { Badge } from '@/components/ui/badge';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Textarea } from '@/components/ui/textarea';
    import { formatIdr, statusBadgeClass } from '$lib/format';

    let {
        shifts,
        myOpenShift,
        filters,
    }: {
        shifts: { data: Array<any>; links: Array<any> };
        myOpenShift: any;
        filters: { status: string };
    } = $props();

    const openForm = useForm({
        opening_cash: '100000',
        notes: '',
    });

    let closingShift = $state<any>(null);
    let closeDialogOpen = $state(false);
    const closeForm = useForm({
        actual_cash: '',
        notes: '',
    });

    function submitOpenShift(e: SubmitEvent): void {
        e.preventDefault();
        openForm.post('/shifts/open');
    }

    function openCloseDialog(shift: any): void {
        closingShift = shift;
        closeForm.actual_cash = String(shift.computed_expected_cash ?? shift.opening_cash ?? 0);
        closeForm.notes = '';
        closeDialogOpen = true;
    }

    function submitCloseShift(e: SubmitEvent): void {
        e.preventDefault();
        if (!closingShift) return;
        closeForm.post(`/shifts/${closingShift.id}/close`, {
            onSuccess: () => {
                closeDialogOpen = false;
                closingShift = null;
            },
        });
    }

    function filterStatus(status: string): void {
        router.get('/shifts', status ? { status } : {}, { preserveState: true, replace: true });
    }
</script>

<AppShell title="Shift Kasir & Rekonsiliasi Kas" subtitle="Shift wajib dibuka sebelum transaksi top-up dan biaya kartu tunai">
    <!-- Active Shift or Open Shift Panel -->
    {#if myOpenShift}
        <Card.Root class="border-emerald-600/40">
            <Card.Header>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <Card.Title>Shift Aktif Anda: <span class="font-money">{myOpenShift.shift_number}</span></Card.Title>
                        <Card.Description>Buka laci kasir sesuai modal awal dan serahkan uang fisik saat tutup shift.</Card.Description>
                    </div>
                    <Button variant="destructive" class="min-h-[44px]" onclick={() => openCloseDialog({
                        ...myOpenShift,
                        computed_expected_cash: myOpenShift.opening_cash + myOpenShift.cash_topup_total + myOpenShift.card_fee_cash_total,
                    })}>
                        Tutup Shift &amp; Hitung Kas
                    </Button>
                </div>
            </Card.Header>
            <Card.Content>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-lg border border-border p-3">
                        <p class="text-xs text-muted-foreground">Modal Awal</p>
                        <p class="font-money text-lg font-bold">{formatIdr(myOpenShift.opening_cash)}</p>
                    </div>
                    <div class="rounded-lg border border-border p-3">
                        <p class="text-xs text-muted-foreground">Top-Up Tunai</p>
                        <p class="font-money text-lg font-bold">{formatIdr(myOpenShift.cash_topup_total)}</p>
                    </div>
                    <div class="rounded-lg border border-border p-3">
                        <p class="text-xs text-muted-foreground">Biaya Kartu Tunai</p>
                        <p class="font-money text-lg font-bold">{formatIdr(myOpenShift.card_fee_cash_total)}</p>
                    </div>
                    <div class="rounded-lg border border-border p-3 bg-muted/40">
                        <p class="text-xs text-muted-foreground">Estimasi Kas di Laci</p>
                        <p class="font-money text-lg font-bold text-teal-700 dark:text-teal-300">
                            {formatIdr(myOpenShift.opening_cash + myOpenShift.cash_topup_total + myOpenShift.card_fee_cash_total)}
                        </p>
                    </div>
                </div>
            </Card.Content>
        </Card.Root>
    {:else}
        <Card.Root>
            <Card.Header>
                <Card.Title>Buka Shift Kasir Baru</Card.Title>
                <Card.Description>Masukkan jumlah uang modal awal di laci kasir sebelum melayani top-up.</Card.Description>
            </Card.Header>
            <Card.Content>
                <form onsubmit={submitOpenShift} class="grid grid-cols-1 gap-4 sm:grid-cols-3 sm:items-end">
                    <div class="space-y-1.5">
                        <Label for="opening_cash">Modal Awal Kasir (IDR)</Label>
                        <Input
                            id="opening_cash"
                            type="number"
                            min="0"
                            step="1000"
                            required
                            bind:value={openForm.opening_cash}
                            class="font-money min-h-[44px]"
                        />
                        {#if openForm.errors.opening_cash}
                            <p class="text-xs text-destructive">{openForm.errors.opening_cash}</p>
                        {/if}
                    </div>
                    <div class="space-y-1.5">
                        <Label for="shift_notes">Catatan Pembukaan (Opsional)</Label>
                        <Input id="shift_notes" type="text" placeholder="Shift pagi / kasir depan" bind:value={openForm.notes} class="min-h-[44px]" />
                    </div>
                    <Button type="submit" disabled={openForm.processing} class="min-h-[44px]">
                        {openForm.processing ? 'Membuka...' : 'Buka Shift Sekarang'}
                    </Button>
                </form>
            </Card.Content>
        </Card.Root>
    {/if}

    <!-- Shift History -->
    <Card.Root>
        <Card.Header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <Card.Title>Riwayat Shift &amp; Selisih Kas</Card.Title>
                <Card.Description>Rekonsiliasi antara uang kas sistem dengan uang fisik yang disetor</Card.Description>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button variant={filters.status === '' ? 'default' : 'outline'} class="min-h-[44px]" onclick={() => filterStatus('')}>Semua</Button>
                <Button variant={filters.status === 'open' ? 'default' : 'outline'} class="min-h-[44px]" onclick={() => filterStatus('open')}>Terbuka</Button>
                <Button variant={filters.status === 'closed' ? 'default' : 'outline'} class="min-h-[44px]" onclick={() => filterStatus('closed')}>Ditutup</Button>
            </div>
        </Card.Header>
        <Card.Content>
            {#if shifts.data.length === 0}
                <EmptyState title="Belum ada catatan shift" description="Riwayat buka dan tutup shift kasir akan muncul di sini." />
            {:else}
                <div class="space-y-3 sm:hidden">
                    {#each shifts.data as s}
                        <div class="rounded-lg border border-border p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-money text-xs font-semibold">{s.shift_number}</span>
                                <Badge class={statusBadgeClass(s.status)}>{s.status === 'open' ? 'Terbuka' : 'Ditutup'}</Badge>
                            </div>
                            <p class="font-semibold">{s.cashier_name} ({s.device_name})</p>
                            <p class="text-xs text-muted-foreground">Buka: {s.opened_at_wib} WIB</p>
                            <div class="grid grid-cols-2 gap-2 text-xs pt-1">
                                <div><span class="text-muted-foreground">Estimasi:</span> <span class="font-money font-semibold">{formatIdr(s.expected_cash ?? s.computed_expected_cash)}</span></div>
                                <div><span class="text-muted-foreground">Fisik:</span> <span class="font-money font-semibold">{s.actual_cash !== null ? formatIdr(s.actual_cash) : '-'}</span></div>
                            </div>
                            {#if s.status === 'open'}
                                <Button variant="outline" class="min-h-[44px] w-full" onclick={() => openCloseDialog(s)}>Tutup Shift</Button>
                            {/if}
                        </div>
                    {/each}
                </div>

                <div tabindex="0" role="region" aria-label="Tabel shift kasir" class="hidden sm:block overflow-x-auto">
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
                                <Table.Head class="text-right">Aksi</Table.Head>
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
                                    <Table.Cell class="text-right">
                                        {#if s.status === 'open'}
                                            <Button variant="outline" size="sm" class="min-h-[36px]" onclick={() => openCloseDialog(s)}>Tutup</Button>
                                        {:else}
                                            <span class="text-xs text-muted-foreground">{s.closed_at_wib ?? '-'}</span>
                                        {/if}
                                    </Table.Cell>
                                </Table.Row>
                            {/each}
                        </Table.Body>
                    </Table.Root>
                </div>
            {/if}
        </Card.Content>
    </Card.Root>

    <Dialog.Root bind:open={closeDialogOpen}>
        <Dialog.Content class="sm:max-w-md">
            <Dialog.Header>
                <Dialog.Title>Tutup Shift {closingShift?.shift_number ?? ''}</Dialog.Title>
                <Dialog.Description>Masukkan total uang tunai fisik yang dihitung di laci kasir.</Dialog.Description>
            </Dialog.Header>
            <form onsubmit={submitCloseShift} class="space-y-4">
                <div class="rounded-lg bg-muted p-3 text-sm">
                    <p class="text-muted-foreground">Kas Sistem (Modal + Tunai Masuk):</p>
                    <p class="font-money text-lg font-bold">{formatIdr(closingShift?.computed_expected_cash ?? 0)}</p>
                </div>
                <div class="space-y-1.5">
                    <Label for="actual_cash">Kas Fisik Dihitung (IDR)</Label>
                    <Input id="actual_cash" type="number" min="0" required bind:value={closeForm.actual_cash} class="font-money min-h-[44px]" />
                </div>
                <div class="space-y-1.5">
                    <Label for="close_notes">Catatan Penutupan</Label>
                    <Textarea id="close_notes" rows={2} placeholder="Alasan selisih kas atau catatan serah terima" bind:value={closeForm.notes} />
                </div>
                <Dialog.Footer>
                    <Button type="button" variant="outline" class="min-h-[44px]" onclick={() => (closeDialogOpen = false)}>Batal</Button>
                    <Button type="submit" variant="destructive" disabled={closeForm.processing} class="min-h-[44px]">
                        {closeForm.processing ? 'Menyimpan...' : 'Konfirmasi Tutup Shift'}
                    </Button>
                </Dialog.Footer>
            </form>
        </Dialog.Content>
    </Dialog.Root>
</AppShell>
