<script lang="ts">
    import { page, useForm } from '@inertiajs/svelte';
    import AppShell from '@/components/AppShell.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import * as Card from '@/components/ui/card';
    import * as Table from '@/components/ui/table';
    import * as Dialog from '@/components/ui/dialog';
    import { Button } from '@/components/ui/button';
    import { Badge } from '@/components/ui/badge';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { formatIdr, formatNumber, statusBadgeClass } from '$lib/format';
    import Plus from '@lucide/svelte/icons/plus';

    let {
        wahana,
        categories,
    }: {
        wahana: Array<any>;
        categories: Array<{ id: string; name: string }>;
    } = $props();

    const perms = $derived((page.props as any).auth?.user?.permissions ?? {});
    let modalOpen = $state(false);
    let catModalOpen = $state(false);
    let editing = $state<any>(null);

    const form = useForm({
        category_id: '',
        code: '',
        name: '',
        description: '',
        price: '25000',
        weekend_price: '',
        duration_minutes: '',
        status: 'active',
        display_order: '1',
    });

    const catForm = useForm({ name: '' });

    function openCreate(): void {
        editing = null;
        form.reset();
        form.status = 'active';
        form.price = '25000';
        modalOpen = true;
    }

    function openEdit(item: any): void {
        editing = item;
        form.category_id = item.category_id ?? '';
        form.code = item.code;
        form.name = item.name;
        form.description = item.description ?? '';
        form.price = String(item.price);
        form.weekend_price = item.weekend_price !== null ? String(item.weekend_price) : '';
        form.duration_minutes = item.duration_minutes !== null ? String(item.duration_minutes) : '';
        form.status = item.status;
        form.display_order = String(item.display_order ?? 0);
        modalOpen = true;
    }

    function submitWahana(e: SubmitEvent): void {
        e.preventDefault();
        if (editing) {
            form.patch(`/wahana/${editing.id}`, { onSuccess: () => (modalOpen = false) });
        } else {
            form.post('/wahana', { onSuccess: () => (modalOpen = false) });
        }
    }

    function submitCategory(e: SubmitEvent): void {
        e.preventDefault();
        catForm.post('/wahana/categories', {
            onSuccess: () => {
                catForm.reset();
                catModalOpen = false;
            },
        });
    }
</script>

<AppShell title="Manajemen Wahana" subtitle="Atur tarif weekday/weekend dan pantau pendapatan per wahana">
    {#if perms.manage_operations}
        <div class="flex flex-wrap justify-end gap-2">
            <Button variant="outline" class="min-h-[44px]" onclick={() => (catModalOpen = true)}>Tambah Kategori</Button>
            <Button class="min-h-[44px] gap-2" onclick={openCreate}>
                <Plus class="size-4" aria-hidden="true" />
                <span>Tambah Wahana</span>
            </Button>
        </div>
    {/if}

    <Card.Root>
        <Card.Header>
            <Card.Title>Daftar Wahana Bermain</Card.Title>
            <Card.Description>Setiap perubahan harga tercatat di audit log dan tidak memengaruhi riwayat transaksi lama.</Card.Description>
        </Card.Header>
        <Card.Content>
            {#if wahana.length === 0}
                <EmptyState title="Belum ada wahana" description="Tambahkan wahana agar operator POS dapat memproses tap kartu." />
            {:else}
                <div class="space-y-3 sm:hidden">
                    {#each wahana as w}
                        <div class="rounded-lg border border-border p-4 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-money text-xs text-muted-foreground">{w.code}</span>
                                <Badge class={statusBadgeClass(w.status)}>{w.status}</Badge>
                            </div>
                            <p class="font-semibold">{w.name}</p>
                            <p class="text-xs text-muted-foreground">{w.category_name}</p>
                            <div class="flex items-center justify-between text-sm">
                                <span class="font-money font-bold">{formatIdr(w.price)}</span>
                                <span class="text-xs text-muted-foreground">{formatNumber(w.guest_count)} kunjungan</span>
                            </div>
                            {#if perms.manage_operations}
                                <Button variant="outline" class="min-h-[44px] w-full" onclick={() => openEdit(w)}>Ubah Tarif / Detail</Button>
                            {/if}
                        </div>
                    {/each}
                </div>

                <div tabindex="0" role="region" aria-label="Tabel wahana" class="hidden sm:block overflow-x-auto">
                    <Table.Root>
                        <Table.Header>
                            <Table.Row>
                                <Table.Head>Kode</Table.Head>
                                <Table.Head>Nama Wahana</Table.Head>
                                <Table.Head>Kategori</Table.Head>
                                <Table.Head class="text-right">Tarif Weekday</Table.Head>
                                <Table.Head class="text-right">Tarif Weekend</Table.Head>
                                <Table.Head class="text-right">Kunjungan</Table.Head>
                                <Table.Head class="text-right">Total Pendapatan</Table.Head>
                                <Table.Head>Status</Table.Head>
                                {#if perms.manage_operations}
                                    <Table.Head class="text-right">Aksi</Table.Head>
                                {/if}
                            </Table.Row>
                        </Table.Header>
                        <Table.Body>
                            {#each wahana as w}
                                <Table.Row>
                                    <Table.Cell class="font-money text-xs">{w.code}</Table.Cell>
                                    <Table.Cell class="font-medium">{w.name}</Table.Cell>
                                    <Table.Cell class="text-muted-foreground">{w.category_name}</Table.Cell>
                                    <Table.Cell class="font-money text-right">{formatIdr(w.price)}</Table.Cell>
                                    <Table.Cell class="font-money text-right">{w.weekend_price !== null ? formatIdr(w.weekend_price) : '-'}</Table.Cell>
                                    <Table.Cell class="font-money text-right">{formatNumber(w.guest_count)}</Table.Cell>
                                    <Table.Cell class="font-money text-right font-semibold text-teal-700 dark:text-teal-300">{formatIdr(w.revenue)}</Table.Cell>
                                    <Table.Cell><Badge class={statusBadgeClass(w.status)}>{w.status}</Badge></Table.Cell>
                                    {#if perms.manage_operations}
                                        <Table.Cell class="text-right">
                                            <Button variant="outline" size="sm" class="min-h-[36px]" onclick={() => openEdit(w)}>Edit</Button>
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
        <Dialog.Content class="sm:max-w-lg">
            <Dialog.Header>
                <Dialog.Title>{editing ? `Ubah Wahana ${editing.code}` : 'Tambah Wahana Baru'}</Dialog.Title>
            </Dialog.Header>
            <form onsubmit={submitWahana} class="space-y-4">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="wh_code">Kode Wahana</Label>
                        <Input id="wh_code" required disabled={!!editing} placeholder="WHN-005" bind:value={form.code} class="font-money min-h-[44px]" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="wh_cat">Kategori</Label>
                        <select id="wh_cat" bind:value={form.category_id} class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                            <option value="">Tanpa Kategori</option>
                            {#each categories as c}
                                <option value={c.id}>{c.name}</option>
                            {/each}
                        </select>
                    </div>
                </div>
                <div class="space-y-1.5">
                    <Label for="wh_name">Nama Wahana</Label>
                    <Input id="wh_name" required bind:value={form.name} class="min-h-[44px]" />
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="wh_price">Tarif Weekday (IDR)</Label>
                        <Input id="wh_price" type="number" min="0" required bind:value={form.price} class="font-money min-h-[44px]" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="wh_weekend">Tarif Weekend (Opsional)</Label>
                        <Input id="wh_weekend" type="number" min="0" bind:value={form.weekend_price} class="font-money min-h-[44px]" />
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="wh_dur">Durasi Menit (Opsional)</Label>
                        <Input id="wh_dur" type="number" min="1" bind:value={form.duration_minutes} class="min-h-[44px]" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="wh_status">Status</Label>
                        <select id="wh_status" bind:value={form.status} class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <Dialog.Footer>
                    <Button type="button" variant="outline" class="min-h-[44px]" onclick={() => (modalOpen = false)}>Batal</Button>
                    <Button type="submit" disabled={form.processing} class="min-h-[44px]">Simpan Wahana</Button>
                </Dialog.Footer>
            </form>
        </Dialog.Content>
    </Dialog.Root>

    <Dialog.Root bind:open={catModalOpen}>
        <Dialog.Content class="sm:max-w-sm">
            <Dialog.Header><Dialog.Title>Tambah Kategori Wahana</Dialog.Title></Dialog.Header>
            <form onsubmit={submitCategory} class="space-y-4">
                <div class="space-y-1.5">
                    <Label for="cat_name">Nama Kategori</Label>
                    <Input id="cat_name" required bind:value={catForm.name} class="min-h-[44px]" />
                </div>
                <Dialog.Footer>
                    <Button type="button" variant="outline" class="min-h-[44px]" onclick={() => (catModalOpen = false)}>Batal</Button>
                    <Button type="submit" disabled={catForm.processing} class="min-h-[44px]">Simpan</Button>
                </Dialog.Footer>
            </form>
        </Dialog.Content>
    </Dialog.Root>
</AppShell>
