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
    import { formatIdr, txTypeLabel } from '$lib/format';
    import Smartphone from '@lucide/svelte/icons/smartphone';

    let {
        transactions,
        filters,
    }: {
        transactions: { data: Array<any>; links: Array<any> };
        filters: { search: string; type: string };
    } = $props();

    let search = $state(filters.search);
    let type = $state(filters.type);

    const txTypeOptions = [
        { value: '', label: 'Semua Tipe' },
        { value: 'PLAY_CHARGE', label: 'Main Wahana' },
        { value: 'TOPUP', label: 'Top-Up Saldo' },
        { value: 'CARD_ISSUANCE', label: 'Biaya Kartu Baru' },
        { value: 'CARD_REPLACEMENT', label: 'Ganti Kartu Hilang' },
        { value: 'REFUND', label: 'Refund' },
        { value: 'REVERSAL', label: 'Reversal' },
    ];

    function runFilter(e?: SubmitEvent): void {
        e?.preventDefault();
        router.get('/transactions', {
            ...(search ? { search } : {}),
            ...(type ? { type } : {}),
        }, { preserveState: true, replace: true });
    }
</script>

<AppShell
    title="Riwayat Transaksi"
    subtitle="Mode pantau (read-only) · Seluruh transaksi bermain & refund diproses di Flutter POS"
>
    <div class="flex items-center gap-2.5 rounded-xl border border-border bg-muted/40 px-4 py-3 text-xs text-muted-foreground">
        <Smartphone class="size-4 shrink-0 text-[#1d69d4]" aria-hidden="true" />
        <span>Otorisasi refund dan pembatalan transaksi dilakukan dengan PIN Supervisor melalui terminal Flutter POS.</span>
    </div>

    <Card.Root class="rounded-xl border border-border bg-card shadow-[0_1px_3px_rgba(15,23,42,0.06)] ring-0">
        <Card.Content class="p-4">
            <form onsubmit={runFilter} class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:items-end">
                <div class="space-y-1.5">
                    <Label for="tx_search">Cari Nomor Transaksi / Nama Member</Label>
                    <Input id="tx_search" type="search" placeholder="TRX-... atau nama member" bind:value={search} class="min-h-[42px]" />
                </div>
                <div class="space-y-1.5">
                    <Label for="tx_type">Tipe Transaksi</Label>
                    <ShadcnSelect id="tx_type" bind:value={type} options={txTypeOptions} onValueChange={() => runFilter()} />
                </div>
                <Button type="submit" class="min-h-[42px]">Filter Transaksi</Button>
            </form>
        </Card.Content>
    </Card.Root>

    <Card.Root class="rounded-xl border border-border bg-card shadow-[0_1px_3px_rgba(15,23,42,0.06)] ring-0">
        <Card.Content class="pt-6">
            {#if transactions.data.length === 0}
                <EmptyState
                    title="Tidak ada transaksi ditemukan"
                    description="Ubah filter pencarian atau tunggu transaksi masuk dari terminal Flutter POS."
                />
            {:else}
                <div class="space-y-3 sm:hidden">
                    {#each transactions.data as tx}
                        <div class="space-y-2 rounded-lg border border-border p-4">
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
                                {:else}
                                    <span class="text-xs text-muted-foreground">{tx.payment_method}</span>
                                {/if}
                            </div>
                        </div>
                    {/each}
                </div>

                <div tabindex="0" role="region" aria-label="Tabel seluruh transaksi" class="hidden overflow-x-auto sm:block">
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
                                <Table.Head class="text-right">Status</Table.Head>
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
</AppShell>
