<script lang="ts">
    import { page, router, useForm } from '@inertiajs/svelte';
    import AppShell from '@/components/AppShell.svelte';
    import StatCard from '@/components/StatCard.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import ShadcnSelect from '@/components/ShadcnSelect.svelte';
    import ShadcnDatePicker from '@/components/ShadcnDatePicker.svelte';
    import * as Card from '@/components/ui/card';
    import * as Table from '@/components/ui/table';
    import * as Dialog from '@/components/ui/dialog';
    import { Button } from '@/components/ui/button';
    import { Badge } from '@/components/ui/badge';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Textarea } from '@/components/ui/textarea';
    import { formatIdr } from '$lib/format';
    import Plus from '@lucide/svelte/icons/plus';
    import ArrowDownRight from '@lucide/svelte/icons/arrow-down-right';
    import Receipt from '@lucide/svelte/icons/receipt';

    let {
        expenses,
        totalFiltered,
        monthTotal,
        categories,
        filters,
    }: {
        expenses: { data: Array<any>; links: Array<any> };
        totalFiltered: number;
        monthTotal: number;
        categories: Array<{ value: string; label: string }>;
        filters: { category: string; search: string };
    } = $props();

    const perms = $derived((page.props as any).auth?.user?.permissions ?? {});
    let search = $state(filters.search);
    let category = $state(filters.category);
    let modalOpen = $state(false);
    let editing = $state<any>(null);
    let deleteTarget = $state<any>(null);

    const todayWib = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(new Date());

    const form = useForm({
        category: 'operasional',
        title: '',
        amount: '',
        payment_method: 'cash',
        spent_at: todayWib,
        notes: '',
    });

    const filterCategoryOptions = $derived([
        { value: '', label: 'Semua Kategori' },
        ...categories,
    ]);

    const paymentOptions = [
        { value: 'cash', label: 'Tunai' },
        { value: 'noncash', label: 'Transfer / Non-Tunai' },
    ];

    function runFilter(e?: SubmitEvent): void {
        e?.preventDefault();
        router.get('/expenses', {
            ...(search ? { search } : {}),
            ...(category ? { category } : {}),
        }, { preserveState: true, replace: true });
    }

    function openCreate(): void {
        editing = null;
        form.reset();
        form.category = 'operasional';
        form.payment_method = 'cash';
        form.spent_at = todayWib;
        modalOpen = true;
    }

    function openEdit(item: any): void {
        editing = item;
        form.category = item.category;
        form.title = item.title;
        form.amount = String(item.amount);
        form.payment_method = item.payment_method;
        form.spent_at = item.spent_at_date;
        form.notes = item.notes ?? '';
        modalOpen = true;
    }

    function submit(e: SubmitEvent): void {
        e.preventDefault();
        if (editing) {
            form.patch(`/expenses/${editing.id}`, { onSuccess: () => (modalOpen = false) });
        } else {
            form.post('/expenses', { onSuccess: () => (modalOpen = false) });
        }
    }

    function confirmDelete(): void {
        if (!deleteTarget) return;
        router.delete(`/expenses/${deleteTarget.id}`, {
            onSuccess: () => (deleteTarget = null),
        });
    }
</script>

<AppShell title="Pengeluaran Operasional" subtitle="Catat biaya operasional, listrik, perawatan, perlengkapan, dan gaji">
    {#snippet actions()}
        {#if perms.manage_expenses}
            <Button class="gap-1.5" onclick={openCreate}>
                <Plus aria-hidden="true" />
                <span>Catat Pengeluaran</span>
            </Button>
        {/if}
    {/snippet}

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <StatCard label="Pengeluaran Bulan Ini" value={formatIdr(monthTotal)} hint="Akumulasi biaya operasional bulan berjalan" tone="amber">
            {#snippet icon()}
                <ArrowDownRight class="size-3.5" />
            {/snippet}
        </StatCard>
        <StatCard label="Total Sesuai Filter" value={formatIdr(totalFiltered)} hint={`${expenses.data.length} baris ditampilkan`} tone="blue">
            {#snippet icon()}
                <Receipt class="size-3.5" />
            {/snippet}
        </StatCard>
    </section>

    <Card.Root>
        <Card.Content>
            <form onsubmit={runFilter} class="flex flex-col gap-2 sm:flex-row sm:items-end">
                <div class="flex-1 space-y-1">
                    <Label for="exp_search" class="text-xs">Cari Judul / No. Pengeluaran</Label>
                    <Input id="exp_search" type="search" placeholder="EXP-... atau nama pengeluaran" bind:value={search} />
                </div>
                <div class="space-y-1 sm:w-48">
                    <Label for="exp_cat" class="text-xs">Kategori</Label>
                    <ShadcnSelect id="exp_cat" bind:value={category} options={filterCategoryOptions} onValueChange={() => runFilter()} />
                </div>
                <Button type="submit">Cari</Button>
            </form>
        </Card.Content>
    </Card.Root>

    <Card.Root>
        <Card.Content>
            {#if expenses.data.length === 0}
                <EmptyState title="Belum ada pengeluaran" description="Catat pengeluaran operasional agar laporan laba bersih akurat." />
            {:else}
                <div class="space-y-2.5 sm:hidden">
                    {#each expenses.data as e}
                        <div class="space-y-1.5 rounded-lg border border-border p-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-money text-xs text-muted-foreground">{e.expense_number}</span>
                                <Badge variant="secondary">{e.category_label}</Badge>
                            </div>
                            <p class="font-semibold">{e.title}</p>
                            <div class="flex items-center justify-between text-xs text-muted-foreground">
                                <span>{e.spent_at_wib} · {e.payment_method}</span>
                                <span class="font-money text-[13px] font-bold text-red-700">{formatIdr(e.amount)}</span>
                            </div>
                            {#if perms.manage_expenses}
                                <div class="flex gap-2 pt-1">
                                    <Button variant="outline" size="sm" class="flex-1" onclick={() => openEdit(e)}>Edit</Button>
                                    {#if perms.manage_operations}
                                        <Button variant="destructive" size="sm" class="flex-1" onclick={() => (deleteTarget = e)}>Hapus</Button>
                                    {/if}
                                </div>
                            {/if}
                        </div>
                    {/each}
                </div>

                <div tabindex="0" role="region" aria-label="Tabel pengeluaran operasional" class="hidden overflow-x-auto sm:block">
                    <Table.Root>
                        <Table.Header>
                            <Table.Row>
                                <Table.Head>No. Pengeluaran</Table.Head>
                                <Table.Head>Tanggal (WIB)</Table.Head>
                                <Table.Head>Kategori</Table.Head>
                                <Table.Head>Judul</Table.Head>
                                <Table.Head>Metode</Table.Head>
                                <Table.Head>Dicatat Oleh</Table.Head>
                                <Table.Head class="text-right">Nominal</Table.Head>
                                {#if perms.manage_expenses}
                                    <Table.Head class="text-right">Aksi</Table.Head>
                                {/if}
                            </Table.Row>
                        </Table.Header>
                        <Table.Body>
                            {#each expenses.data as e}
                                <Table.Row>
                                    <Table.Cell class="font-money text-xs">{e.expense_number}</Table.Cell>
                                    <Table.Cell class="text-xs text-muted-foreground">{e.spent_at_wib}</Table.Cell>
                                    <Table.Cell><Badge variant="secondary">{e.category_label}</Badge></Table.Cell>
                                    <Table.Cell class="font-medium">
                                        {e.title}
                                        {#if e.notes}
                                            <div class="text-xs font-normal text-muted-foreground">{e.notes}</div>
                                        {/if}
                                    </Table.Cell>
                                    <Table.Cell class="text-xs">{e.payment_method}</Table.Cell>
                                    <Table.Cell class="text-xs text-muted-foreground">{e.staff_name}</Table.Cell>
                                    <Table.Cell class="font-money text-right font-semibold text-red-700">{formatIdr(e.amount)}</Table.Cell>
                                    {#if perms.manage_expenses}
                                        <Table.Cell class="text-right">
                                            <div class="inline-flex gap-1.5">
                                                <Button variant="outline" size="sm" onclick={() => openEdit(e)}>Edit</Button>
                                                {#if perms.manage_operations}
                                                    <Button variant="destructive" size="sm" onclick={() => (deleteTarget = e)}>Hapus</Button>
                                                {/if}
                                            </div>
                                        </Table.Cell>
                                    {/if}
                                </Table.Row>
                            {/each}
                        </Table.Body>
                    </Table.Root>
                </div>
            {/if}
        </Card.Content>
    </Card.Root>

    <Dialog.Root bind:open={modalOpen}>
        <Dialog.Content class="sm:max-w-md">
            <Dialog.Header>
                <Dialog.Title>{editing ? `Ubah ${editing.expense_number}` : 'Catat Pengeluaran Baru'}</Dialog.Title>
            </Dialog.Header>
            <form onsubmit={submit} class="space-y-3">
                <div class="space-y-1">
                    <Label for="exp_f_title">Judul Pengeluaran</Label>
                    <Input id="exp_f_title" required placeholder="Contoh: Token listrik playground" bind:value={form.title} />
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="space-y-1">
                        <Label for="exp_f_cat">Kategori</Label>
                        <ShadcnSelect id="exp_f_cat" bind:value={form.category} options={categories} />
                    </div>
                    <div class="space-y-1">
                        <Label for="exp_f_date">Tanggal (WIB)</Label>
                        <ShadcnDatePicker id="exp_f_date" bind:value={form.spent_at} />
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="space-y-1">
                        <Label for="exp_f_amount">Nominal (IDR)</Label>
                        <Input id="exp_f_amount" type="number" min="1" required bind:value={form.amount} class="font-money" />
                    </div>
                    <div class="space-y-1">
                        <Label for="exp_f_pay">Metode</Label>
                        <ShadcnSelect id="exp_f_pay" bind:value={form.payment_method} options={paymentOptions} />
                    </div>
                </div>
                <div class="space-y-1">
                    <Label for="exp_f_notes">Catatan (Opsional)</Label>
                    <Textarea id="exp_f_notes" rows={2} placeholder="Nomor nota / keterangan tambahan" bind:value={form.notes} />
                </div>
                <Dialog.Footer>
                    <Button type="button" variant="outline" onclick={() => (modalOpen = false)}>Batal</Button>
                    <Button type="submit" disabled={form.processing}>Simpan</Button>
                </Dialog.Footer>
            </form>
        </Dialog.Content>
    </Dialog.Root>

    <Dialog.Root open={deleteTarget !== null} onOpenChange={(o) => { if (!o) deleteTarget = null; }}>
        <Dialog.Content class="sm:max-w-sm">
            <Dialog.Header>
                <Dialog.Title>Hapus {deleteTarget?.expense_number}?</Dialog.Title>
                <Dialog.Description>Catatan "{deleteTarget?.title}" sebesar {formatIdr(deleteTarget?.amount)} akan dihapus.</Dialog.Description>
            </Dialog.Header>
            <Dialog.Footer>
                <Button type="button" variant="outline" onclick={() => (deleteTarget = null)}>Batal</Button>
                <Button type="button" variant="destructive" onclick={confirmDelete}>Hapus Sekarang</Button>
            </Dialog.Footer>
        </Dialog.Content>
    </Dialog.Root>
</AppShell>
