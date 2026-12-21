<script lang="ts">
    import { page, useForm } from '@inertiajs/svelte';
    import AppShell from '@/components/AppShell.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import ShadcnSelect from '@/components/ShadcnSelect.svelte';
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
        tickets,
    }: {
        tickets: Array<any>;
    } = $props();

    const perms = $derived((page.props as any).auth?.user?.permissions ?? {});
    let modalOpen = $state(false);
    let editing = $state<any>(null);

    const form = useForm({
        code: '',
        name: '',
        description: '',
        price: '35000',
        weekend_price: '',
        duration_minutes: '120',
        guests_per_unit: '1',
        status: 'active',
        display_order: '1',
    });

    const statusOptions = [
        { value: 'active', label: 'Aktif' },
        { value: 'inactive', label: 'Nonaktif' },
    ];

    function openCreate(): void {
        editing = null;
        form.reset();
        form.status = 'active';
        form.price = '35000';
        form.duration_minutes = '120';
        form.guests_per_unit = '1';
        modalOpen = true;
    }

    function openEdit(item: any): void {
        editing = item;
        form.code = item.code;
        form.name = item.name;
        form.description = item.description ?? '';
        form.price = String(item.price);
        form.weekend_price = item.weekend_price !== null ? String(item.weekend_price) : '';
        form.duration_minutes = item.duration_minutes !== null ? String(item.duration_minutes) : '';
        form.guests_per_unit = String(item.guests_per_unit ?? 1);
        form.status = item.status;
        form.display_order = String(item.display_order ?? 0);
        modalOpen = true;
    }

    function submitTicket(e: SubmitEvent): void {
        e.preventDefault();
        if (editing) {
            form.patch(`/tickets/${editing.id}`, { onSuccess: () => (modalOpen = false) });
        } else {
            form.post('/tickets', { onSuccess: () => (modalOpen = false) });
        }
    }
</script>

<AppShell title="Paket & Tiket Masuk" subtitle="Atur tarif tiket all-in (anak, dewasa, paket keluarga) untuk akses seluruh playground">
    {#snippet actions()}
        {#if perms.manage_operations}
            <Button class="gap-1.5" onclick={openCreate}>
                <Plus aria-hidden="true" />
                <span>Tambah Paket / Tiket</span>
            </Button>
        {/if}
    {/snippet}

    <Card.Root>
        <Card.Header>
            <Card.Title>Daftar Paket &amp; Tiket Masuk</Card.Title>
            <Card.Description>Setiap transaksi menyimpan snapshot harga sehingga perubahan tarif tidak mengubah laporan lama.</Card.Description>
        </Card.Header>
        <Card.Content>
            {#if tickets.length === 0}
                <EmptyState title="Belum ada paket atau tiket" description="Tambahkan tarif tiket masuk agar terminal POS dapat memproses tap kartu." />
            {:else}
                <div class="space-y-2.5 sm:hidden">
                    {#each tickets as t}
                        <div class="space-y-1.5 rounded-lg border border-border p-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-money text-xs text-muted-foreground">{t.code}</span>
                                <Badge class={statusBadgeClass(t.status)}>{t.status}</Badge>
                            </div>
                            <p class="font-semibold">{t.name}</p>
                            <p class="text-xs text-muted-foreground">{t.guests_per_unit} orang/unit · {formatNumber(t.guest_count)} pengunjung</p>
                            <div class="flex items-center justify-between text-[13px]">
                                <span class="font-money font-bold">{formatIdr(t.price)}</span>
                                <span class="font-money font-semibold text-emerald-700">{formatIdr(t.revenue)}</span>
                            </div>
                            {#if perms.manage_operations}
                                <Button variant="outline" size="sm" class="w-full" onclick={() => openEdit(t)}>Ubah Tarif</Button>
                            {/if}
                        </div>
                    {/each}
                </div>

                <div tabindex="0" role="region" aria-label="Tabel paket dan tiket" class="hidden overflow-x-auto sm:block">
                    <Table.Root>
                        <Table.Header>
                            <Table.Row>
                                <Table.Head>Kode</Table.Head>
                                <Table.Head>Nama Paket / Tiket</Table.Head>
                                <Table.Head class="text-right">Isi Orang</Table.Head>
                                <Table.Head class="text-right">Tarif Weekday</Table.Head>
                                <Table.Head class="text-right">Tarif Weekend</Table.Head>
                                <Table.Head class="text-right">Terjual</Table.Head>
                                <Table.Head class="text-right">Pengunjung</Table.Head>
                                <Table.Head class="text-right">Pendapatan</Table.Head>
                                <Table.Head>Status</Table.Head>
                                {#if perms.manage_operations}
                                    <Table.Head class="text-right">Aksi</Table.Head>
                                {/if}
                            </Table.Row>
                        </Table.Header>
                        <Table.Body>
                            {#each tickets as t}
                                <Table.Row>
                                    <Table.Cell class="font-money text-xs">{t.code}</Table.Cell>
                                    <Table.Cell class="font-medium">
                                        {t.name}
                                        {#if t.description}
                                            <div class="text-xs font-normal text-muted-foreground">{t.description}</div>
                                        {/if}
                                    </Table.Cell>
                                    <Table.Cell class="font-money text-right">{t.guests_per_unit}</Table.Cell>
                                    <Table.Cell class="font-money text-right">{formatIdr(t.price)}</Table.Cell>
                                    <Table.Cell class="font-money text-right">{t.weekend_price !== null ? formatIdr(t.weekend_price) : '-'}</Table.Cell>
                                    <Table.Cell class="font-money text-right">{formatNumber(t.qty_sold)}</Table.Cell>
                                    <Table.Cell class="font-money text-right">{formatNumber(t.guest_count)}</Table.Cell>
                                    <Table.Cell class="font-money text-right font-semibold text-emerald-700">{formatIdr(t.revenue)}</Table.Cell>
                                    <Table.Cell><Badge class={statusBadgeClass(t.status)}>{t.status}</Badge></Table.Cell>
                                    {#if perms.manage_operations}
                                        <Table.Cell class="text-right">
                                            <Button variant="outline" size="sm" onclick={() => openEdit(t)}>Edit</Button>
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
                <Dialog.Title>{editing ? `Ubah ${editing.code}` : 'Tambah Paket / Tiket Baru'}</Dialog.Title>
            </Dialog.Header>
            <form onsubmit={submitTicket} class="space-y-3">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="space-y-1">
                        <Label for="tk_code">Kode Tiket</Label>
                        <Input id="tk_code" required disabled={!!editing} placeholder="TKT-BALITA" bind:value={form.code} class="font-money" />
                    </div>
                    <div class="space-y-1">
                        <Label for="tk_guests">Jumlah Orang per Unit</Label>
                        <Input id="tk_guests" type="number" min="1" max="20" required bind:value={form.guests_per_unit} class="font-money" />
                    </div>
                </div>
                <div class="space-y-1">
                    <Label for="tk_name">Nama Paket / Tiket</Label>
                    <Input id="tk_name" required placeholder="Contoh: Tiket Anak All-In" bind:value={form.name} />
                </div>
                <div class="space-y-1">
                    <Label for="tk_desc">Keterangan (Opsional)</Label>
                    <Input id="tk_desc" placeholder="Detail akses tiket" bind:value={form.description} />
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="space-y-1">
                        <Label for="tk_price">Tarif Weekday (IDR)</Label>
                        <Input id="tk_price" type="number" min="0" required bind:value={form.price} class="font-money" />
                    </div>
                    <div class="space-y-1">
                        <Label for="tk_weekend">Tarif Weekend (Opsional)</Label>
                        <Input id="tk_weekend" type="number" min="0" bind:value={form.weekend_price} class="font-money" />
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="space-y-1">
                        <Label for="tk_dur">Durasi Menit (Opsional)</Label>
                        <Input id="tk_dur" type="number" min="1" bind:value={form.duration_minutes} class="font-money" />
                    </div>
                    <div class="space-y-1">
                        <Label for="tk_status">Status</Label>
                        <ShadcnSelect id="tk_status" bind:value={form.status} options={statusOptions} />
                    </div>
                </div>
                <Dialog.Footer>
                    <Button type="button" variant="outline" onclick={() => (modalOpen = false)}>Batal</Button>
                    <Button type="submit" disabled={form.processing}>Simpan Paket / Tiket</Button>
                </Dialog.Footer>
            </form>
        </Dialog.Content>
    </Dialog.Root>
</AppShell>
