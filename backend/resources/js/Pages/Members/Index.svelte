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
    import { formatIdr, newIdempotencyKey, statusBadgeClass } from '$lib/format';
    import Search from '@lucide/svelte/icons/search';
    import UserPlus from '@lucide/svelte/icons/user-plus';

    let {
        members,
        filters,
        cardIssuanceFee,
    }: {
        members: { data: Array<any>; links: Array<any> };
        filters: { search: string; status: string };
        cardIssuanceFee: number;
    } = $props();

    let search = $state(filters.search);
    let status = $state(filters.status);
    let registerOpen = $state(false);

    const form = useForm({
        full_name: '',
        phone_number: '',
        card_uid: '',
        date_of_birth: '',
        gender: '',
        payment_method: 'cash',
        notes: '',
        idempotency_key: newIdempotencyKey(),
    });

    function runSearch(e?: SubmitEvent): void {
        e?.preventDefault();
        router.get('/members', {
            ...(search ? { search } : {}),
            ...(status ? { status } : {}),
        }, { preserveState: true, replace: true });
    }

    function openRegister(): void {
        form.reset();
        form.idempotency_key = newIdempotencyKey();
        registerOpen = true;
    }

    function submitRegister(e: SubmitEvent): void {
        e.preventDefault();
        form.post('/members', {
            onSuccess: () => {
                registerOpen = false;
            },
        });
    }
</script>

<AppShell title="Member & Kartu NFC" subtitle="Pendaftaran wajib Nama + No. HP, kartu sebagai identitas UID">
    <Card.Root>
        <Card.Content class="p-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <form onsubmit={runSearch} class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="flex-1 space-y-1.5">
                        <Label for="member-search">Cari Nama, No. HP, Kode Member, atau UID Kartu</Label>
                        <div class="relative">
                            <Input
                                id="member-search"
                                type="search"
                                placeholder="Ketik nama, 0812..., MBR-..., atau UID hex"
                                bind:value={search}
                                class="min-h-[44px] pr-10"
                            />
                            <Search class="pointer-events-none absolute top-3 right-3 size-4 text-muted-foreground" aria-hidden="true" />
                        </div>
                    </div>
                    <div class="space-y-1.5 sm:w-44">
                        <Label for="member-status-filter">Status</Label>
                        <select
                            id="member-status-filter"
                            bind:value={status}
                            onchange={() => runSearch()}
                            class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="">Semua Status</option>
                            <option value="active">Aktif</option>
                            <option value="suspended">Ditangguhkan</option>
                            <option value="blocked">Diblokir</option>
                        </select>
                    </div>
                    <Button type="submit" variant="outline" class="min-h-[44px]">Cari</Button>
                </form>

                <Button type="button" onclick={openRegister} class="min-h-[44px] gap-2">
                    <UserPlus class="size-4" aria-hidden="true" />
                    <span>Daftarkan Member</span>
                </Button>
            </div>
        </Card.Content>
    </Card.Root>

    <Card.Root>
        <Card.Header>
            <Card.Title>Daftar Member Terdaftar</Card.Title>
            <Card.Description>
                Tarif kartu baru saat ini: {cardIssuanceFee === 0 ? 'Gratis (Rp 0)' : formatIdr(cardIssuanceFee)} (dapat diatur di Pengaturan).
            </Card.Description>
        </Card.Header>
        <Card.Content>
            {#if members.data.length === 0}
                <EmptyState
                    title="Belum ada data member"
                    description="Daftarkan member pertama dengan nama, nomor HP, dan tap UID kartu NFC."
                >
                    {#snippet action()}
                        <Button type="button" onclick={openRegister} class="min-h-[44px]">Daftarkan Member Pertama</Button>
                    {/snippet}
                </EmptyState>
            {:else}
                <!-- Mobile cards -->
                <div class="space-y-3 sm:hidden">
                    {#each members.data as m}
                        <a href={`/members/${m.id}`} class="block rounded-lg border border-border p-4 hover:bg-muted/50 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-money text-xs text-muted-foreground">{m.member_code}</span>
                                <Badge class={statusBadgeClass(m.status)}>{m.status}</Badge>
                            </div>
                            <p class="text-base font-semibold text-foreground">{m.full_name}</p>
                            <p class="text-xs text-muted-foreground">HP: {m.phone_number} | UID: <span class="font-money">{m.active_card_uid ?? 'Tidak ada kartu aktif'}</span></p>
                            <p class="font-money text-sm font-bold text-teal-700 dark:text-teal-300">Saldo: {formatIdr(m.balance)}</p>
                        </a>
                    {/each}
                </div>

                <!-- Desktop table -->
                <div tabindex="0" role="region" aria-label="Tabel daftar member" class="hidden sm:block overflow-x-auto">
                    <Table.Root>
                        <Table.Header>
                            <Table.Row>
                                <Table.Head>Kode</Table.Head>
                                <Table.Head>Nama Lengkap</Table.Head>
                                <Table.Head>Nomor HP</Table.Head>
                                <Table.Head>UID Kartu Aktif</Table.Head>
                                <Table.Head>Status</Table.Head>
                                <Table.Head class="text-right">Saldo Wallet</Table.Head>
                                <Table.Head class="text-right">Detail</Table.Head>
                            </Table.Row>
                        </Table.Header>
                        <Table.Body>
                            {#each members.data as m}
                                <Table.Row>
                                    <Table.Cell class="font-money text-xs">{m.member_code}</Table.Cell>
                                    <Table.Cell class="font-medium">{m.full_name}</Table.Cell>
                                    <Table.Cell class="font-money text-xs">{m.phone_number}</Table.Cell>
                                    <Table.Cell class="font-money text-xs">{m.active_card_uid ?? '-'}</Table.Cell>
                                    <Table.Cell><Badge class={statusBadgeClass(m.status)}>{m.status}</Badge></Table.Cell>
                                    <Table.Cell class="font-money text-right font-semibold">{formatIdr(m.balance)}</Table.Cell>
                                    <Table.Cell class="text-right">
                                        <Button variant="outline" size="sm" href={`/members/${m.id}`} class="min-h-[36px]">Kelola</Button>
                                    </Table.Cell>
                                </Table.Row>
                            {/each}
                        </Table.Body>
                    </Table.Root>
                </div>
            {/if}
        </Card.Content>
    </Card.Root>

    <Dialog.Root bind:open={registerOpen}>
        <Dialog.Content class="sm:max-w-lg">
            <Dialog.Header>
                <Dialog.Title>Daftarkan Member &amp; Kartu NFC Baru</Dialog.Title>
                <Dialog.Description>
                    Biaya kartu baru: {cardIssuanceFee === 0 ? 'Gratis (Rp 0)' : formatIdr(cardIssuanceFee)}.
                    {cardIssuanceFee > 0 ? ' Pastikan Anda sudah membuka shift kasir.' : ''}
                </Dialog.Description>
            </Dialog.Header>
            <form onsubmit={submitRegister} class="space-y-4">
                <div class="space-y-1.5">
                    <Label for="reg_name">Nama Lengkap Member</Label>
                    <Input id="reg_name" required placeholder="Nama anak / orang tua" bind:value={form.full_name} class="min-h-[44px]" />
                    {#if form.errors.full_name}<p class="text-xs text-destructive">{form.errors.full_name}</p>{/if}
                </div>

                <div class="space-y-1.5">
                    <Label for="reg_phone">Nomor HP (Wajib)</Label>
                    <Input id="reg_phone" type="tel" required placeholder="081234567890" bind:value={form.phone_number} class="min-h-[44px]" />
                    {#if form.errors.phone_number}<p class="text-xs text-destructive">{form.errors.phone_number}</p>{/if}
                </div>

                <div class="space-y-1.5">
                    <Label for="reg_uid">UID Kartu NFC (Hex)</Label>
                    <Input id="reg_uid" required placeholder="Contoh: 04A1B2C3" bind:value={form.card_uid} class="font-money min-h-[44px]" />
                    {#if form.errors.card_uid}<p class="text-xs text-destructive">{form.errors.card_uid}</p>{/if}
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="reg_dob">Tanggal Lahir (Opsional)</Label>
                        <Input id="reg_dob" type="date" bind:value={form.date_of_birth} class="min-h-[44px]" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="reg_gender">Gender (Opsional)</Label>
                        <select id="reg_gender" bind:value={form.gender} class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                            <option value="">Tidak dipilih</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                </div>

                {#if cardIssuanceFee > 0}
                    <div class="space-y-1.5">
                        <Label for="reg_payment">Metode Pembayaran Biaya Kartu</Label>
                        <select id="reg_payment" bind:value={form.payment_method} class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                            <option value="cash">Tunai di Kasir</option>
                            <option value="noncash">Non-Tunai (QRIS/EDC)</option>
                        </select>
                    </div>
                {/if}

                <Dialog.Footer>
                    <Button type="button" variant="outline" class="min-h-[44px]" onclick={() => (registerOpen = false)}>Batal</Button>
                    <Button type="submit" disabled={form.processing} class="min-h-[44px]">
                        {form.processing ? 'Menyimpan...' : 'Simpan & Aktifkan Kartu'}
                    </Button>
                </Dialog.Footer>
            </form>
        </Dialog.Content>
    </Dialog.Root>
</AppShell>
