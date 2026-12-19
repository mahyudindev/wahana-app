<script lang="ts">
    import { page, router, useForm } from '@inertiajs/svelte';
    import AppShell from '@/components/AppShell.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import * as Card from '@/components/ui/card';
    import * as Table from '@/components/ui/table';
    import * as Dialog from '@/components/ui/dialog';
    import { Button } from '@/components/ui/button';
    import { Badge } from '@/components/ui/badge';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { formatIdr, newIdempotencyKey, txTypeLabel } from '$lib/format';

    let {
        transactions,
        filters,
    }: {
        transactions: { data: Array<any>; links: Array<any> };
        filters: { search: string; type: string };
    } = $props();

    const perms = $derived((page.props as any).auth?.user?.permissions ?? {});
    let search = $state(filters.search);
    let type = $state(filters.type);
    let refundTarget = $state<any>(null);

    const refundForm = useForm({
        reason: '',
        pin: '',
        refund_type: 'REFUND',
        idempotency_key: newIdempotencyKey(),
    });

    function runFilter(e?: SubmitEvent): void {
        e?.preventDefault();
        router.get('/transactions', {
            ...(search ? { search } : {}),
            ...(type ? { type } : {}),
        }, { preserveState: true, replace: true });
    }

    function openRefund(tx: any): void {
        refundTarget = tx;
        refundForm.reset();
        refundForm.refund_type = 'REFUND';
        refundForm.idempotency_key = newIdempotencyKey();
    }

    function submitRefund(e: SubmitEvent): void {
        e.preventDefault();
        if (!refundTarget) return;
        refundForm.post(`/transactions/${refundTarget.id}/refund`, {
            onSuccess: () => {
                refundTarget = null;
            },
        });
    }
</script>

<AppShell title="Riwayat Transaksi" subtitle="Daftar transaksi bermain, top-up, biaya kartu, dan refund">
    <Card.Root>
        <Card.Content class="p-4">
            <form onsubmit={runFilter} class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:items-end">
                <div class="space-y-1.5">
                    <Label for="tx_search">Cari Nomor Transaksi / Nama Member</Label>
                    <Input id="tx_search" type="search" placeholder="TRX-... atau nama member" bind:value={search} class="min-h-[44px]" />
                </div>
                <div class="space-y-1.5">
                    <Label for="tx_type">Tipe Transaksi</Label>
                    <select id="tx_type" bind:value={type} onchange={() => runFilter()} class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                        <option value="">Semua Tipe</option>
                        <option value="PLAY_CHARGE">Main Wahana</option>
                        <option value="TOPUP">Top-Up Saldo</option>
                        <option value="CARD_ISSUANCE">Biaya Kartu Baru</option>
                        <option value="CARD_REPLACEMENT">Ganti Kartu Hilang</option>
                        <option value="REFUND">Refund</option>
                        <option value="REVERSAL">Reversal</option>
                    </select>
                </div>
                <Button type="submit" class="min-h-[44px]">Filter Transaksi</Button>
            </form>
        </Card.Content>
    </Card.Root>

    <Card.Root>
        <Card.Content class="pt-6">
            {#if transactions.data.length === 0}
                <EmptyState title="Tidak ada transaksi ditemukan" description="Ubah filter atau lakukan transaksi melalui POS dan menu Wallet." />
            {:else}
                <div class="space-y-3 sm:hidden">
                    {#each transactions.data as tx}
                        <div class="rounded-lg border border-border p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-money text-xs font-semibold">{tx.transaction_number}</span>
                                <Badge variant="secondary">{txTypeLabel(tx.type)}</Badge>
                            </div>
                            <p class="font-semibold">{tx.member_name}</p>
                            <p class="text-xs text-muted-foreground">{tx.items_summary} | {tx.transacted_at_wib} WIB</p>
                            <div class="flex items-center justify-between">
                                <span class="font-money font-bold">{formatIdr(tx.total_amount)}</span>
                                {#if tx.is_refunded}
                                    <Badge variant="destructive">Sudah Di-refund</Badge>
                                {:else if tx.can_refund && perms.approve_refund}
                                    <Button variant="outline" size="sm" class="min-h-[36px]" onclick={() => openRefund(tx)}>Refund PIN</Button>
                                {/if}
                            </div>
                        </div>
                    {/each}
                </div>

                <div tabindex="0" role="region" aria-label="Tabel seluruh transaksi" class="hidden sm:block overflow-x-auto">
                    <Table.Root>
                        <Table.Header>
                            <Table.Row>
                                <Table.Head>No. Transaksi</Table.Head>
                                <Table.Head>Waktu (WIB)</Table.Head>
                                <Table.Head>Tipe</Table.Head>
                                <Table.Head>Member</Table.Head>
                                <Table.Head>Detail / Wahana</Table.Head>
                                <Table.Head>Staf / Terminal</Table.Head>
                                <Table.Head class="text-right">Nominal</Table.Head>
                                <Table.Head class="text-right">Status / Aksi</Table.Head>
                            </Table.Row>
                        </Table.Header>
                        <Table.Body>
                            {#each transactions.data as tx}
                                <Table.Row>
                                    <Table.Cell class="font-money text-xs">{tx.transaction_number}</Table.Cell>
                                    <Table.Cell class="text-xs text-muted-foreground">{tx.transacted_at_wib}</Table.Cell>
                                    <Table.Cell><Badge variant="secondary">{txTypeLabel(tx.type)}</Badge></Table.Cell>
                                    <Table.Cell>{tx.member_name}</Table.Cell>
                                    <Table.Cell class="text-xs">{tx.items_summary}</Table.Cell>
                                    <Table.Cell class="text-xs">{tx.staff_name}<div class="text-muted-foreground">{tx.device_name}</div></Table.Cell>
                                    <Table.Cell class="font-money text-right font-semibold">{formatIdr(tx.total_amount)}</Table.Cell>
                                    <Table.Cell class="text-right">
                                        {#if tx.is_refunded}
                                            <Badge variant="destructive">Di-refund</Badge>
                                        {:else if tx.can_refund && perms.approve_refund}
                                            <Button variant="outline" size="sm" class="min-h-[36px]" onclick={() => openRefund(tx)}>Refund</Button>
                                        {:else}
                                            <span class="text-xs text-muted-foreground">{tx.payment_method}</span>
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

    <Dialog.Root open={refundTarget !== null} onOpenChange={(o) => { if (!o) refundTarget = null; }}>
        <Dialog.Content class="sm:max-w-md">
            <Dialog.Header>
                <Dialog.Title>Refund Transaksi {refundTarget?.transaction_number}</Dialog.Title>
                <Dialog.Description>
                    Saldo sebesar {formatIdr(refundTarget?.total_amount)} akan dikembalikan ke wallet {refundTarget?.member_name}.
                </Dialog.Description>
            </Dialog.Header>
            <form onsubmit={submitRefund} class="space-y-4">
                <div class="space-y-1.5">
                    <Label for="ref_type">Jenis Koreksi</Label>
                    <select id="ref_type" bind:value={refundForm.refund_type} class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                        <option value="REFUND">Refund (Pengembalian Dana)</option>
                        <option value="REVERSAL">Reversal (Pembatalan Kesalahan Tap)</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <Label for="ref_reason">Alasan Refund (Wajib)</Label>
                    <Input id="ref_reason" required minlength={3} placeholder="Contoh: Salah tap wahana oleh operator" bind:value={refundForm.reason} class="min-h-[44px]" />
                </div>
                <div class="space-y-1.5">
                    <Label for="ref_pin">PIN Otorisasi Supervisor / Owner</Label>
                    <Input id="ref_pin" type="password" inputmode="numeric" required bind:value={refundForm.pin} class="min-h-[44px]" />
                </div>
                <Dialog.Footer>
                    <Button type="button" variant="outline" class="min-h-[44px]" onclick={() => (refundTarget = null)}>Batal</Button>
                    <Button type="submit" variant="destructive" disabled={refundForm.processing} class="min-h-[44px]">Konfirmasi Refund</Button>
                </Dialog.Footer>
            </form>
        </Dialog.Content>
    </Dialog.Root>
</AppShell>
