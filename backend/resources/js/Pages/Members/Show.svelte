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

    let {
        member,
        wallet,
        cards,
        ledger,
        cardReplacementFee,
    }: {
        member: any;
        wallet: any;
        cards: Array<any>;
        ledger: Array<any>;
        cardReplacementFee: number;
    } = $props();

    let editOpen = $state(false);
    let blockTarget = $state<any>(null);
    let replaceTarget = $state<any>(null);

    const editForm = useForm({
        full_name: member.full_name,
        phone_number: member.phone_number,
        notes: member.notes ?? '',
    });

    const blockForm = useForm({
        reason: '',
        status: 'lost',
    });

    const replaceForm = useForm({
        new_uid: '',
        reason: 'Kartu hilang, beli kartu pengganti',
        payment_method: 'cash',
        idempotency_key: newIdempotencyKey(),
    });

    function submitEdit(e: SubmitEvent): void {
        e.preventDefault();
        editForm.patch(`/members/${member.id}`, { onSuccess: () => (editOpen = false) });
    }

    function submitBlock(e: SubmitEvent): void {
        e.preventDefault();
        if (!blockTarget) return;
        blockForm.post(`/cards/${blockTarget.id}/block`, {
            onSuccess: () => {
                blockTarget = null;
                blockForm.reset();
            },
        });
    }

    function openReplace(card: any): void {
        replaceTarget = card;
        replaceForm.new_uid = '';
        replaceForm.idempotency_key = newIdempotencyKey();
    }

    function submitReplace(e: SubmitEvent): void {
        e.preventDefault();
        if (!replaceTarget) return;
        replaceForm.post(`/cards/${replaceTarget.id}/replace`, {
            onSuccess: () => {
                replaceTarget = null;
            },
        });
    }

    function setMemberStatus(nextStatus: string): void {
        router.post(`/members/${member.id}/status`, { status: nextStatus });
    }
</script>

<AppShell title={member.full_name} subtitle={`Kode Member: ${member.member_code}`}>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <Button variant="outline" href="/members" class="min-h-[44px]">Kembali ke Daftar Member</Button>
        <div class="flex flex-wrap gap-2">
            <Button variant="outline" class="min-h-[44px]" onclick={() => (editOpen = true)}>Ubah Profil</Button>
            {#if member.status === 'active'}
                <Button variant="destructive" class="min-h-[44px]" onclick={() => setMemberStatus('suspended')}>Tangguhkan Member</Button>
            {:else}
                <Button class="min-h-[44px]" onclick={() => setMemberStatus('active')}>Aktifkan Kembali</Button>
            {/if}
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <Card.Root>
            <Card.Header class="pb-2">
                <Card.Description>Saldo Wallet Server (Utuh Saat Ganti Kartu)</Card.Description>
                <Card.Title class="font-money text-2xl text-teal-700 dark:text-teal-300">{formatIdr(wallet?.balance ?? 0)}</Card.Title>
            </Card.Header>
            <Card.Content class="text-xs text-muted-foreground">
                Status Wallet: {wallet?.status ?? 'active'} | Seq #{wallet?.last_sequence_no ?? 0}
            </Card.Content>
        </Card.Root>

        <Card.Root>
            <Card.Header class="pb-2">
                <Card.Description>Informasi Kontak</Card.Description>
                <Card.Title class="font-money text-lg">{member.phone_number}</Card.Title>
            </Card.Header>
            <Card.Content class="text-xs text-muted-foreground">
                Terdaftar: {member.created_at_wib} WIB
            </Card.Content>
        </Card.Root>

        <Card.Root>
            <Card.Header class="pb-2">
                <Card.Description>Status Keanggotaan</Card.Description>
                <div class="pt-1">
                    <Badge class={statusBadgeClass(member.status)}>{member.status}</Badge>
                </div>
            </Card.Header>
            <Card.Content class="text-xs text-muted-foreground">
                {member.notes || 'Tidak ada catatan'}
            </Card.Content>
        </Card.Root>
    </div>

    <!-- Linked NFC Cards -->
    <Card.Root>
        <Card.Header>
            <Card.Title>Kartu NFC Terhubung</Card.Title>
            <Card.Description>
                Jika kartu hilang, gunakan tombol "Ganti Kartu Hilang" agar kartu lama langsung mati dan kartu baru mewarisi saldo member.
                Tarif ganti kartu: {cardReplacementFee === 0 ? 'Gratis (Rp 0)' : formatIdr(cardReplacementFee)}.
            </Card.Description>
        </Card.Header>
        <Card.Content>
            {#if cards.length === 0}
                <EmptyState title="Belum ada kartu terhubung" description="Member belum memiliki kartu NFC." />
            {:else}
                <div tabindex="0" role="region" aria-label="Daftar kartu NFC member" class="overflow-x-auto">
                    <Table.Root>
                        <Table.Header>
                            <Table.Row>
                                <Table.Head>UID Kartu</Table.Head>
                                <Table.Head>Status</Table.Head>
                                <Table.Head>Diterbitkan (WIB)</Table.Head>
                                <Table.Head>Alasan Blokir</Table.Head>
                                <Table.Head class="text-right">Aksi</Table.Head>
                            </Table.Row>
                        </Table.Header>
                        <Table.Body>
                            {#each cards as card}
                                <Table.Row>
                                    <Table.Cell class="font-money font-semibold">{card.uid}</Table.Cell>
                                    <Table.Cell><Badge class={statusBadgeClass(card.status)}>{card.status}</Badge></Table.Cell>
                                    <Table.Cell>{card.issued_at_wib}</Table.Cell>
                                    <Table.Cell class="text-muted-foreground">{card.blocked_reason ?? '-'}</Table.Cell>
                                    <Table.Cell class="text-right">
                                        {#if card.status === 'active'}
                                            <div class="inline-flex flex-wrap justify-end gap-2">
                                                <Button variant="outline" size="sm" class="min-h-[36px]" onclick={() => openReplace(card)}>
                                                    Ganti Kartu Hilang
                                                </Button>
                                                <Button variant="destructive" size="sm" class="min-h-[36px]" onclick={() => (blockTarget = card)}>
                                                    Blokir
                                                </Button>
                                            </div>
                                        {:else}
                                            <span class="text-xs text-muted-foreground">Nonaktif ({card.blocked_at_wib ?? '-'})</span>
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

    <!-- Wallet Ledger History -->
    <Card.Root>
        <Card.Header>
            <Card.Title>Buku Besar Saldo (Immutable Ledger)</Card.Title>
            <Card.Description>30 mutasi terbaru pada wallet member ini</Card.Description>
        </Card.Header>
        <Card.Content>
            {#if ledger.length === 0}
                <EmptyState title="Belum ada mutasi saldo" description="Top-up atau transaksi bermain akan tercatat permanen di sini." />
            {:else}
                <div tabindex="0" role="region" aria-label="Riwayat ledger saldo member" class="overflow-x-auto">
                    <Table.Root>
                        <Table.Header>
                            <Table.Row>
                                <Table.Head>#</Table.Head>
                                <Table.Head>No. Transaksi</Table.Head>
                                <Table.Head>Tipe</Table.Head>
                                <Table.Head class="text-right">Mutasi</Table.Head>
                                <Table.Head class="text-right">Saldo Akhir</Table.Head>
                                <Table.Head>Waktu (WIB)</Table.Head>
                            </Table.Row>
                        </Table.Header>
                        <Table.Body>
                            {#each ledger as e}
                                <Table.Row>
                                    <Table.Cell class="font-money text-xs">{e.sequence_no}</Table.Cell>
                                    <Table.Cell class="font-money text-xs">{e.transaction_number}</Table.Cell>
                                    <Table.Cell><Badge variant="secondary">{e.entry_type}</Badge></Table.Cell>
                                    <Table.Cell class="font-money text-right font-semibold {e.signed_amount >= 0 ? 'text-teal-700 dark:text-teal-300' : 'text-red-700 dark:text-red-300'}">
                                        {e.signed_amount >= 0 ? '+' : ''}{formatIdr(e.signed_amount)}
                                    </Table.Cell>
                                    <Table.Cell class="font-money text-right font-semibold">{formatIdr(e.balance_after)}</Table.Cell>
                                    <Table.Cell class="text-xs text-muted-foreground">{e.created_at_wib}</Table.Cell>
                                </Table.Row>
                            {/each}
                        </Table.Body>
                    </Table.Root>
                </div>
            {/if}
        </Card.Content>
    </Card.Root>

    <!-- Edit Profile Dialog -->
    <Dialog.Root bind:open={editOpen}>
        <Dialog.Content class="sm:max-w-md">
            <Dialog.Header>
                <Dialog.Title>Ubah Profil Member</Dialog.Title>
            </Dialog.Header>
            <form onsubmit={submitEdit} class="space-y-4">
                <div class="space-y-1.5">
                    <Label for="edit_name">Nama Lengkap</Label>
                    <Input id="edit_name" required bind:value={editForm.full_name} class="min-h-[44px]" />
                </div>
                <div class="space-y-1.5">
                    <Label for="edit_phone">Nomor HP</Label>
                    <Input id="edit_phone" required bind:value={editForm.phone_number} class="min-h-[44px]" />
                </div>
                <div class="space-y-1.5">
                    <Label for="edit_notes">Catatan</Label>
                    <Input id="edit_notes" bind:value={editForm.notes} class="min-h-[44px]" />
                </div>
                <Dialog.Footer>
                    <Button type="button" variant="outline" class="min-h-[44px]" onclick={() => (editOpen = false)}>Batal</Button>
                    <Button type="submit" disabled={editForm.processing} class="min-h-[44px]">Simpan</Button>
                </Dialog.Footer>
            </form>
        </Dialog.Content>
    </Dialog.Root>

    <!-- Block Card Dialog -->
    <Dialog.Root open={blockTarget !== null} onOpenChange={(o) => { if (!o) blockTarget = null; }}>
        <Dialog.Content class="sm:max-w-md">
            <Dialog.Header>
                <Dialog.Title>Blokir Kartu {blockTarget?.uid}</Dialog.Title>
                <Dialog.Description>Kartu yang diblokir tidak bisa digunakan lagi untuk transaksi.</Dialog.Description>
            </Dialog.Header>
            <form onsubmit={submitBlock} class="space-y-4">
                <div class="space-y-1.5">
                    <Label for="block_status">Status Kartu</Label>
                    <select id="block_status" bind:value={blockForm.status} class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                        <option value="lost">Hilang (Lost)</option>
                        <option value="blocked">Diblokir (Blocked)</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <Label for="block_reason">Alasan</Label>
                    <Input id="block_reason" required placeholder="Contoh: Kartu hilang dilaporkan orang tua" bind:value={blockForm.reason} class="min-h-[44px]" />
                </div>
                <Dialog.Footer>
                    <Button type="button" variant="outline" class="min-h-[44px]" onclick={() => (blockTarget = null)}>Batal</Button>
                    <Button type="submit" variant="destructive" disabled={blockForm.processing} class="min-h-[44px]">Blokir Sekarang</Button>
                </Dialog.Footer>
            </form>
        </Dialog.Content>
    </Dialog.Root>

    <!-- Replace Lost Card Dialog -->
    <Dialog.Root open={replaceTarget !== null} onOpenChange={(o) => { if (!o) replaceTarget = null; }}>
        <Dialog.Content class="sm:max-w-md">
            <Dialog.Header>
                <Dialog.Title>Ganti Kartu Hilang ({replaceTarget?.uid})</Dialog.Title>
                <Dialog.Description>
                    Kartu lama dinonaktifkan dan saldo {formatIdr(wallet?.balance ?? 0)} dipastikan tetap utuh di kartu baru.
                    Biaya penggantian: {cardReplacementFee === 0 ? 'Gratis (Rp 0)' : formatIdr(cardReplacementFee)}.
                </Dialog.Description>
            </Dialog.Header>
            <form onsubmit={submitReplace} class="space-y-4">
                <div class="space-y-1.5">
                    <Label for="replace_uid">UID Kartu Baru (Hex)</Label>
                    <Input id="replace_uid" required placeholder="Contoh: 04D4E5F6" bind:value={replaceForm.new_uid} class="font-money min-h-[44px]" />
                    {#if replaceForm.errors.new_uid}<p class="text-xs text-destructive">{replaceForm.errors.new_uid}</p>{/if}
                </div>
                <div class="space-y-1.5">
                    <Label for="replace_reason">Alasan Penggantian</Label>
                    <Input id="replace_reason" required bind:value={replaceForm.reason} class="min-h-[44px]" />
                </div>
                {#if cardReplacementFee > 0}
                    <div class="space-y-1.5">
                        <Label for="replace_pay">Pembayaran Biaya Ganti Kartu</Label>
                        <select id="replace_pay" bind:value={replaceForm.payment_method} class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                            <option value="cash">Tunai di Kasir</option>
                            <option value="noncash">Non-Tunai</option>
                        </select>
                    </div>
                {/if}
                <Dialog.Footer>
                    <Button type="button" variant="outline" class="min-h-[44px]" onclick={() => (replaceTarget = null)}>Batal</Button>
                    <Button type="submit" disabled={replaceForm.processing} class="min-h-[44px]">Terbitkan Kartu Pengganti</Button>
                </Dialog.Footer>
            </form>
        </Dialog.Content>
    </Dialog.Root>
</AppShell>
