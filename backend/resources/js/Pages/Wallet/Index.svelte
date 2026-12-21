<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import AppShell from '@/components/AppShell.svelte';
    import StatCard from '@/components/StatCard.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import * as Card from '@/components/ui/card';
    import * as Table from '@/components/ui/table';
    import { Button } from '@/components/ui/button';
    import { Badge } from '@/components/ui/badge';
    import { formatIdr, formatNumber } from '$lib/format';
    import Wallet from '@lucide/svelte/icons/wallet';
    import Users from '@lucide/svelte/icons/users';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import Smartphone from '@lucide/svelte/icons/smartphone';

    let {
        summary,
        openShiftsCount,
        recentLedger,
    }: {
        summary: { total_wallets: number; funded_wallets: number; total_liability: number; frozen_count: number };
        openShiftsCount: number;
        recentLedger: Array<any>;
    } = $props();

    const perms = $derived((page.props as any).auth?.user?.permissions ?? {});

    function runReconcile(): void {
        router.post('/wallet/reconcile');
    }
</script>

<AppShell
    title="Pantau Wallet & Ledger"
    subtitle="Mode pantau (read-only) · Top-up & penyesuaian saldo dilakukan di terminal Flutter POS"
>
    {#snippet actions()}
        {#if perms.approve_refund}
            <Button variant="outline" class="min-h-[40px] gap-2" onclick={runReconcile}>
                <ShieldCheck class="size-4" aria-hidden="true" />
                <span>Verifikasi Ledger</span>
            </Button>
        {/if}
    {/snippet}

    <div class="flex items-center gap-2.5 rounded-xl border border-border bg-muted/40 px-4 py-3 text-xs text-muted-foreground">
        <Smartphone class="size-4 shrink-0 text-[#1d69d4]" aria-hidden="true" />
        <span>Top-up tunai/non-tunai dan koreksi saldo dengan PIN Supervisor hanya diproses melalui aplikasi Flutter POS.</span>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <StatCard
            label="Total Kewajiban Saldo"
            value={formatIdr(summary.total_liability)}
            hint="Saldo unspent seluruh member di PostgreSQL"
            tone="blue"
        >
            {#snippet icon()}
                <Wallet class="size-4" />
            {/snippet}
        </StatCard>

        <StatCard
            label="Wallet Terisi & Aktif"
            value={`${formatNumber(summary.funded_wallets)} / ${formatNumber(summary.total_wallets)}`}
            hint={`${formatNumber(summary.frozen_count)} wallet dibekukan`}
            tone="purple"
        >
            {#snippet icon()}
                <Users class="size-4" />
            {/snippet}
        </StatCard>

        <StatCard
            label="Shift Kasir Terbuka"
            value={formatNumber(openShiftsCount)}
            hint="Terminal POS yang siap memproses top-up"
            tone="emerald"
        >
            {#snippet icon()}
                <Smartphone class="size-4" />
            {/snippet}
        </StatCard>
    </div>

    <Card.Root class="rounded-xl border border-border bg-card shadow-[0_1px_3px_rgba(15,23,42,0.06)] ring-0">
        <Card.Header>
            <Card.Title class="text-sm font-semibold">Buku Besar Ledger Terbaru (Immutable)</Card.Title>
            <Card.Description class="text-xs">40 mutasi kredit dan debit saldo terakhir dari seluruh terminal POS</Card.Description>
        </Card.Header>
        <Card.Content>
            {#if recentLedger.length === 0}
                <EmptyState
                    title="Ledger masih kosong"
                    description="Mutasi saldo dari top-up dan tap wahana di Flutter POS akan tampil otomatis di sini."
                />
            {:else}
                <div tabindex="0" role="region" aria-label="Tabel buku besar wallet" class="overflow-x-auto">
                    <Table.Root>
                        <Table.Header>
                            <Table.Row>
                                <Table.Head>No. Transaksi</Table.Head>
                                <Table.Head>Member</Table.Head>
                                <Table.Head>Tipe</Table.Head>
                                <Table.Head>Petugas</Table.Head>
                                <Table.Head class="text-right">Mutasi</Table.Head>
                                <Table.Head class="text-right">Saldo Akhir</Table.Head>
                                <Table.Head>Waktu (WIB)</Table.Head>
                            </Table.Row>
                        </Table.Header>
                        <Table.Body>
                            {#each recentLedger as l}
                                <Table.Row>
                                    <Table.Cell class="font-money text-xs">{l.transaction_number}</Table.Cell>
                                    <Table.Cell class="font-medium">{l.member_name}</Table.Cell>
                                    <Table.Cell><Badge variant="secondary">{l.entry_type}</Badge></Table.Cell>
                                    <Table.Cell class="text-xs text-muted-foreground">{l.actor_name}</Table.Cell>
                                    <Table.Cell class="font-money text-right font-semibold {l.signed_amount >= 0 ? 'text-emerald-700' : 'text-red-700'}">
                                        {l.signed_amount >= 0 ? '+' : ''}{formatIdr(l.signed_amount)}
                                    </Table.Cell>
                                    <Table.Cell class="font-money text-right font-semibold">{formatIdr(l.balance_after)}</Table.Cell>
                                    <Table.Cell class="text-xs text-muted-foreground">{l.created_at_wib}</Table.Cell>
                                </Table.Row>
                            {/each}
                        </Table.Body>
                    </Table.Root>
                </div>
            {/if}
        </Card.Content>
    </Card.Root>
</AppShell>
