<script lang="ts">
    import { page, router, useForm } from '@inertiajs/svelte';
    import AppShell from '@/components/AppShell.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import * as Card from '@/components/ui/card';
    import * as Table from '@/components/ui/table';
    import * as Dialog from '@/components/ui/dialog';
    import * as Alert from '@/components/ui/alert';
    import { Button } from '@/components/ui/button';
    import { Badge } from '@/components/ui/badge';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { formatIdr, formatNumber, newIdempotencyKey } from '$lib/format';

    let {
        summary,
        members,
        recentLedger,
        myOpenShift,
        allowNoncash,
    }: {
        summary: { total_wallets: number; total_liability: number; frozen_count: number };
        members: Array<{ id: string; member_code: string; full_name: string; active_card_uid: string | null; balance: number }>;
        recentLedger: Array<any>;
        myOpenShift: any;
        allowNoncash: boolean;
    } = $props();

    const perms = $derived((page.props as any).auth?.user?.permissions ?? {});
    const presets = [20000, 50000, 100000, 200000];

    const topupForm = useForm({
        member_id: '',
        card_uid: '',
        amount: '50000',
        payment_method: 'cash',
        notes: '',
        idempotency_key: newIdempotencyKey(),
    });

    let adjustOpen = $state(false);
    const adjustForm = useForm({
        member_id: '',
        signed_amount: '',
        reason: '',
        pin: '',
        idempotency_key: newIdempotencyKey(),
    });

    function submitTopup(e: SubmitEvent): void {
        e.preventDefault();
        topupForm.post('/wallet/topups', {
            onSuccess: () => {
                topupForm.idempotency_key = newIdempotencyKey();
                topupForm.notes = '';
            },
        });
    }

    function submitAdjust(e: SubmitEvent): void {
        e.preventDefault();
        adjustForm.post('/wallet/adjustments', {
            onSuccess: () => {
                adjustOpen = false;
                adjustForm.reset();
                adjustForm.idempotency_key = newIdempotencyKey();
            },
        });
    }

    function runReconcile(): void {
        router.post('/wallet/reconcile');
    }
</script>

<AppShell title="Wallet & Top-Up Kasir" subtitle="Seluruh saldo tersimpan di PostgreSQL dan mutasi tercatat immutable">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <Card.Root>
            <Card.Header class="pb-2">
                <Card.Description>Total Kewajiban Saldo Wallet</Card.Description>
                <Card.Title class="font-money text-2xl text-blue-700 dark:text-blue-300">{formatIdr(summary.total_liability)}</Card.Title>
            </Card.Header>
            <Card.Content class="text-xs text-muted-foreground">Total {formatNumber(summary.total_wallets)} wallet member</Card.Content>
        </Card.Root>

        <Card.Root>
            <Card.Header class="pb-2">
                <Card.Description>Status Shift Kasir Anda</Card.Description>
                <Card.Title class="text-lg">
                    {myOpenShift ? myOpenShift.shift_number : 'Belum Ada Shift Terbuka'}
                </Card.Title>
            </Card.Header>
            <Card.Content>
                {#if !myOpenShift}
                    <Button variant="outline" href="/shifts" class="min-h-[44px]">Buka Shift Sekarang</Button>
                {:else}
                    <span class="text-xs text-emerald-700 dark:text-emerald-300 font-medium">Siap memproses top-up</span>
                {/if}
            </Card.Content>
        </Card.Root>

        {#if perms.approve_refund}
            <Card.Root>
                <Card.Header class="pb-2">
                    <Card.Description>Audit &amp; Rekonsiliasi Ledger</Card.Description>
                    <Card.Title class="text-lg">Wallet Dibekukan: {summary.frozen_count}</Card.Title>
                </Card.Header>
                <Card.Content class="flex flex-wrap gap-2">
                    <Button variant="outline" class="min-h-[44px]" onclick={runReconcile}>Verifikasi Ledger</Button>
                    <Button variant="secondary" class="min-h-[44px]" onclick={() => { adjustForm.idempotency_key = newIdempotencyKey(); adjustOpen = true; }}>
                        Penyesuaian PIN
                    </Button>
                </Card.Content>
            </Card.Root>
        {/if}
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
        <!-- Top-Up Form -->
        <Card.Root class="xl:col-span-2">
            <Card.Header>
                <Card.Title>Top-Up Saldo Member</Card.Title>
                <Card.Description>Pilih member atau ketik UID kartu NFC untuk mengisi saldo.</Card.Description>
            </Card.Header>
            <Card.Content>
                {#if !myOpenShift}
                    <Alert.Root class="mb-4 border-amber-500 bg-amber-50 text-slate-950 dark:bg-amber-950/60 dark:text-amber-100">
                        <Alert.Title>Shift Wajib Dibuka</Alert.Title>
                        <Alert.Description>Anda perlu membuka shift kasir terlebih dahulu sebelum memproses top-up.</Alert.Description>
                    </Alert.Root>
                {/if}

                <form onsubmit={submitTopup} class="space-y-4">
                    <div class="space-y-1.5">
                        <Label for="topup_member">Pilih Member</Label>
                        <select
                            id="topup_member"
                            bind:value={topupForm.member_id}
                            class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="">Atau isi UID kartu di bawah...</option>
                            {#each members as m}
                                <option value={m.id}>{m.full_name} ({m.member_code}) - {formatIdr(m.balance)}</option>
                            {/each}
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="topup_uid">Atau UID Kartu NFC</Label>
                        <Input id="topup_uid" placeholder="Contoh: 04A1B2C3" bind:value={topupForm.card_uid} class="font-money min-h-[44px]" />
                    </div>

                    <div class="space-y-2">
                        <Label for="topup_amount">Nominal Top-Up (IDR)</Label>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            {#each presets as p}
                                <Button
                                    type="button"
                                    variant={Number(topupForm.amount) === p ? 'default' : 'outline'}
                                    class="min-h-[44px] font-money text-xs"
                                    onclick={() => (topupForm.amount = String(p))}
                                >
                                    {formatNumber(p)}
                                </Button>
                            {/each}
                        </div>
                        <Input id="topup_amount" type="number" min="1000" step="1000" required bind:value={topupForm.amount} class="font-money min-h-[44px]" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="topup_method">Metode Pembayaran</Label>
                        <select id="topup_method" bind:value={topupForm.payment_method} class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                            <option value="cash">Tunai di Kasir</option>
                            {#if allowNoncash}
                                <option value="noncash">Non-Tunai (QRIS / Transfer / EDC)</option>
                            {/if}
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="topup_notes">Catatan (Opsional)</Label>
                        <Input id="topup_notes" placeholder="Keterangan tambahan" bind:value={topupForm.notes} class="min-h-[44px]" />
                    </div>

                    <Button type="submit" disabled={topupForm.processing || !myOpenShift} class="min-h-[44px] w-full font-semibold">
                        {topupForm.processing ? 'Memproses Top-Up...' : 'Proses Top-Up Saldo'}
                    </Button>
                </form>
            </Card.Content>
        </Card.Root>

        <!-- Ledger Stream -->
        <Card.Root class="xl:col-span-3">
            <Card.Header>
                <Card.Title>Buku Besar Ledger Terbaru</Card.Title>
                <Card.Description>30 mutasi kredit dan debit saldo terakhir</Card.Description>
            </Card.Header>
            <Card.Content>
                {#if recentLedger.length === 0}
                    <EmptyState title="Ledger masih kosong" description="Mutasi saldo akan muncul setelah top-up atau transaksi bermain diposting." />
                {:else}
                    <div tabindex="0" role="region" aria-label="Tabel buku besar wallet" class="overflow-x-auto">
                        <Table.Root>
                            <Table.Header>
                                <Table.Row>
                                    <Table.Head>No. Transaksi</Table.Head>
                                    <Table.Head>Member</Table.Head>
                                    <Table.Head>Tipe</Table.Head>
                                    <Table.Head class="text-right">Mutasi</Table.Head>
                                    <Table.Head class="text-right">Saldo Akhir</Table.Head>
                                    <Table.Head>Waktu (WIB)</Table.Head>
                                </Table.Row>
                            </Table.Header>
                            <Table.Body>
                                {#each recentLedger as l}
                                    <Table.Row>
                                        <Table.Cell class="font-money text-xs">{l.transaction_number}</Table.Cell>
                                        <Table.Cell>{l.member_name}</Table.Cell>
                                        <Table.Cell><Badge variant="secondary">{l.entry_type}</Badge></Table.Cell>
                                        <Table.Cell class="font-money text-right font-semibold {l.signed_amount >= 0 ? 'text-teal-700 dark:text-teal-300' : 'text-red-700 dark:text-red-300'}">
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
    </div>

    <!-- Manual Adjustment Dialog -->
    <Dialog.Root bind:open={adjustOpen}>
        <Dialog.Content class="sm:max-w-md">
            <Dialog.Header>
                <Dialog.Title>Penyesuaian Saldo Manual (Otorisasi PIN)</Dialog.Title>
                <Dialog.Description>Gunakan nilai negatif (misal -10000) untuk pengurangan koreksi, atau positif untuk penambahan.</Dialog.Description>
            </Dialog.Header>
            <form onsubmit={submitAdjust} class="space-y-4">
                <div class="space-y-1.5">
                    <Label for="adj_member">Member</Label>
                    <select id="adj_member" required bind:value={adjustForm.member_id} class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                        <option value="">Pilih Member...</option>
                        {#each members as m}
                            <option value={m.id}>{m.full_name} ({formatIdr(m.balance)})</option>
                        {/each}
                    </select>
                </div>
                <div class="space-y-1.5">
                    <Label for="adj_amount">Nominal Penyesuaian (IDR)</Label>
                    <Input id="adj_amount" type="number" required placeholder="Contoh: 25000 atau -15000" bind:value={adjustForm.signed_amount} class="font-money min-h-[44px]" />
                </div>
                <div class="space-y-1.5">
                    <Label for="adj_reason">Alasan Koreksi (Wajib)</Label>
                    <Input id="adj_reason" required minlength={5} bind:value={adjustForm.reason} class="min-h-[44px]" />
                </div>
                <div class="space-y-1.5">
                    <Label for="adj_pin">PIN Supervisor / Owner (6 Digit)</Label>
                    <Input id="adj_pin" type="password" inputmode="numeric" required bind:value={adjustForm.pin} class="min-h-[44px]" />
                </div>
                <Dialog.Footer>
                    <Button type="button" variant="outline" class="min-h-[44px]" onclick={() => (adjustOpen = false)}>Batal</Button>
                    <Button type="submit" disabled={adjustForm.processing} class="min-h-[44px]">Simpan Penyesuaian</Button>
                </Dialog.Footer>
            </form>
        </Dialog.Content>
    </Dialog.Root>
</AppShell>
