<script lang="ts">
    import AppShell from '@/components/AppShell.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import * as Card from '@/components/ui/card';
    import * as Table from '@/components/ui/table';
    import { Button } from '@/components/ui/button';
    import { Badge } from '@/components/ui/badge';
    import { formatIdr, statusBadgeClass } from '$lib/format';
    import Smartphone from '@lucide/svelte/icons/smartphone';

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
</script>

<AppShell title={member.full_name} subtitle={`Mode pantau · Kode Member: ${member.member_code}`}>
    {#snippet actions()}
        <Button variant="outline" href="/members" class="min-h-[40px]">Kembali ke Daftar Member</Button>
    {/snippet}

    <div class="flex items-center gap-2.5 rounded-xl border border-border bg-muted/40 px-4 py-3 text-xs text-muted-foreground">
        <Smartphone class="size-4 shrink-0 text-[#1d69d4]" aria-hidden="true" />
        <span>
            Perubahan profil, blokir kartu, dan ganti kartu hilang (tarif {cardReplacementFee === 0 ? 'Gratis' : formatIdr(cardReplacementFee)}) dilakukan di terminal Flutter POS.
        </span>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <Card.Root class="rounded-xl border border-border bg-card shadow-[0_1px_3px_rgba(15,23,42,0.06)] ring-0">
            <Card.Header class="pb-2">
                <Card.Description class="text-xs">Saldo Wallet Server (Utuh Saat Ganti Kartu)</Card.Description>
                <Card.Title class="font-money text-2xl text-emerald-700">{formatIdr(wallet?.balance ?? 0)}</Card.Title>
            </Card.Header>
            <Card.Content class="text-xs text-muted-foreground">
                Status Wallet: {wallet?.status ?? 'active'} | Seq #{wallet?.last_sequence_no ?? 0}
            </Card.Content>
        </Card.Root>

        <Card.Root class="rounded-xl border border-border bg-card shadow-[0_1px_3px_rgba(15,23,42,0.06)] ring-0">
            <Card.Header class="pb-2">
                <Card.Description class="text-xs">Informasi Kontak</Card.Description>
                <Card.Title class="font-money text-lg">{member.phone_number}</Card.Title>
            </Card.Header>
            <Card.Content class="text-xs text-muted-foreground">
                Terdaftar: {member.created_at_wib} WIB
            </Card.Content>
        </Card.Root>

        <Card.Root class="rounded-xl border border-border bg-card shadow-[0_1px_3px_rgba(15,23,42,0.06)] ring-0">
            <Card.Header class="pb-2">
                <Card.Description class="text-xs">Status Keanggotaan</Card.Description>
                <div class="pt-1">
                    <Badge class={statusBadgeClass(member.status)}>{member.status}</Badge>
                </div>
            </Card.Header>
            <Card.Content class="text-xs text-muted-foreground">
                {member.notes || 'Tidak ada catatan'}
            </Card.Content>
        </Card.Root>
    </div>

    <Card.Root class="rounded-xl border border-border bg-card shadow-[0_1px_3px_rgba(15,23,42,0.06)] ring-0">
        <Card.Header>
            <Card.Title class="text-sm font-semibold">Riwayat Kartu NFC Terhubung</Card.Title>
            <Card.Description class="text-xs">Kartu yang diganti otomatis dinonaktifkan tanpa menghapus saldo member.</Card.Description>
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
                                <Table.Head>Diblokir (WIB)</Table.Head>
                                <Table.Head>Alasan</Table.Head>
                            </Table.Row>
                        </Table.Header>
                        <Table.Body>
                            {#each cards as card}
                                <Table.Row>
                                    <Table.Cell class="font-money font-semibold">{card.uid}</Table.Cell>
                                    <Table.Cell><Badge class={statusBadgeClass(card.status)}>{card.status}</Badge></Table.Cell>
                                    <Table.Cell class="text-xs">{card.issued_at_wib}</Table.Cell>
                                    <Table.Cell class="text-xs text-muted-foreground">{card.blocked_at_wib ?? '-'}</Table.Cell>
                                    <Table.Cell class="text-xs text-muted-foreground">{card.blocked_reason ?? '-'}</Table.Cell>
                                </Table.Row>
                            {/each}
                        </Table.Body>
                    </Table.Root>
                </div>
            {/if}
        </Card.Content>
    </Card.Root>

    <Card.Root class="rounded-xl border border-border bg-card shadow-[0_1px_3px_rgba(15,23,42,0.06)] ring-0">
        <Card.Header>
            <Card.Title class="text-sm font-semibold">Buku Besar Saldo (Immutable Ledger)</Card.Title>
            <Card.Description class="text-xs">30 mutasi terbaru pada wallet member ini</Card.Description>
        </Card.Header>
        <Card.Content>
            {#if ledger.length === 0}
                <EmptyState title="Belum ada mutasi saldo" description="Mutasi dari Flutter POS akan tercatat permanen di sini." />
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
                                    <Table.Cell class="font-money text-right font-semibold {e.signed_amount >= 0 ? 'text-emerald-700' : 'text-red-700'}">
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
</AppShell>
