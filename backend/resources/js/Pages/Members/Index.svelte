<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AppShell from '@/components/AppShell.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import ShadcnSelect from '@/components/ShadcnSelect.svelte';
    import * as Card from '@/components/ui/card';
    import * as Table from '@/components/ui/table';
    import { Button } from '@/components/ui/button';
    import { Badge } from '@/components/ui/badge';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { formatIdr, statusBadgeClass } from '$lib/format';
    import Search from '@lucide/svelte/icons/search';
    import Smartphone from '@lucide/svelte/icons/smartphone';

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

    const statusOptions = [
        { value: '', label: 'Semua Status' },
        { value: 'active', label: 'Aktif' },
        { value: 'suspended', label: 'Ditangguhkan' },
        { value: 'blocked', label: 'Diblokir' },
    ];

    function runSearch(e?: SubmitEvent): void {
        e?.preventDefault();
        router.get('/members', {
            ...(search ? { search } : {}),
            ...(status ? { status } : {}),
        }, { preserveState: true, replace: true });
    }
</script>

<AppShell
    title="Member & Kartu NFC"
    subtitle="Mode pantau (read-only) · Pendaftaran member & penggantian kartu dilakukan di Flutter POS"
>
    <div class="flex items-center gap-2.5 rounded-xl border border-border bg-muted/40 px-4 py-3 text-xs text-muted-foreground">
        <Smartphone class="size-4 shrink-0 text-[#1d69d4]" aria-hidden="true" />
        <span>
            Pendaftaran member baru, blokir kartu, dan penggantian kartu hilang dilakukan melalui terminal Flutter POS.
            Tarif kartu baru aktif: <strong class="text-foreground">{cardIssuanceFee === 0 ? 'Gratis (Rp 0)' : formatIdr(cardIssuanceFee)}</strong>.
        </span>
    </div>

    <Card.Root class="rounded-xl border border-border bg-card shadow-[0_1px_3px_rgba(15,23,42,0.06)] ring-0">
        <Card.Content class="p-4">
            <form onsubmit={runSearch} class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="flex-1 space-y-1.5">
                    <Label for="member-search">Cari Nama, No. HP, Kode Member, atau UID Kartu</Label>
                    <div class="relative">
                        <Input
                            id="member-search"
                            type="search"
                            placeholder="Ketik nama, 0812..., MBR-..., atau UID hex"
                            bind:value={search}
                            class="min-h-[42px] pr-10"
                        />
                        <Search class="pointer-events-none absolute top-3 right-3 size-4 text-muted-foreground" aria-hidden="true" />
                    </div>
                </div>
                <div class="space-y-1.5 sm:w-44">
                    <Label for="member-status-filter">Status</Label>
                    <ShadcnSelect
                        id="member-status-filter"
                        bind:value={status}
                        options={statusOptions}
                        onValueChange={() => runSearch()}
                    />
                </div>
                <Button type="submit" variant="default" class="min-h-[42px]">Cari</Button>
            </form>
        </Card.Content>
    </Card.Root>

    <Card.Root class="rounded-xl border border-border bg-card shadow-[0_1px_3px_rgba(15,23,42,0.06)] ring-0">
        <Card.Header>
            <Card.Title class="text-sm font-semibold">Daftar Member Terdaftar</Card.Title>
            <Card.Description class="text-xs">Klik detail untuk memantau riwayat kartu NFC dan buku besar saldo member.</Card.Description>
        </Card.Header>
        <Card.Content>
            {#if members.data.length === 0}
                <EmptyState
                    title="Belum ada data member"
                    description="Member yang didaftarkan melalui aplikasi Flutter POS akan tampil otomatis di sini."
                />
            {:else}
                <div class="space-y-3 sm:hidden">
                    {#each members.data as m}
                        <a href={`/members/${m.id}`} class="block space-y-2 rounded-lg border border-border p-4 hover:bg-muted/50">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-money text-xs text-muted-foreground">{m.member_code}</span>
                                <Badge class={statusBadgeClass(m.status)}>{m.status}</Badge>
                            </div>
                            <p class="text-base font-semibold text-foreground">{m.full_name}</p>
                            <p class="text-xs text-muted-foreground">HP: {m.phone_number} | UID: <span class="font-money">{m.active_card_uid ?? 'Tidak ada kartu aktif'}</span></p>
                            <p class="font-money text-sm font-bold text-emerald-700">Saldo: {formatIdr(m.balance)}</p>
                        </a>
                    {/each}
                </div>

                <div tabindex="0" role="region" aria-label="Tabel daftar member" class="hidden overflow-x-auto sm:block">
                    <Table.Root>
                        <Table.Header>
                            <Table.Row>
                                <Table.Head>Kode</Table.Head>
                                <Table.Head>Nama Lengkap</Table.Head>
                                <Table.Head>Nomor HP</Table.Head>
                                <Table.Head>UID Kartu Aktif</Table.Head>
                                <Table.Head>Status</Table.Head>
                                <Table.Head class="text-right">Saldo Wallet</Table.Head>
                                <Table.Head class="text-right">Riwayat</Table.Head>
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
                                        <Button variant="outline" size="sm" href={`/members/${m.id}`} class="min-h-[36px]">Detail</Button>
                                    </Table.Cell>
                                </Table.Row>
                            {/each}
                        </Table.Body>
                    </Table.Root>
                </div>
            {/if}
        </Card.Content>
    </Card.Root>
</AppShell>
