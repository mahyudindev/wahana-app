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
    import { statusBadgeClass } from '$lib/format';

    let {
        devices,
    }: {
        devices: Array<any>;
    } = $props();

    const perms = $derived((page.props as any).auth?.user?.permissions ?? {});
    let modalOpen = $state(false);
    let revokeTarget = $state<any>(null);

    const form = useForm({
        device_code: '',
        name: '',
        model: 'Blueprint mPOS332',
        branch_location: '',
    });

    function submitDevice(e: SubmitEvent): void {
        e.preventDefault();
        form.post('/devices', {
            onSuccess: () => {
                modalOpen = false;
                form.reset();
            },
        });
    }

    function confirmRevoke(): void {
        if (!revokeTarget) return;
        router.post(`/devices/${revokeTarget.id}/revoke`, {}, {
            onSuccess: () => (revokeTarget = null),
        });
    }
</script>

<AppShell title="Terminal POS Terdaftar" subtitle="Kelola perangkat Android POS (Blueprint mPOS332) dan pairing token">
    {#if perms.manage_operations}
        <div class="flex justify-end">
            <Button class="min-h-[44px]" onclick={() => (modalOpen = true)}>Daftarkan Terminal Baru</Button>
        </div>
    {/if}

    <Card.Root>
        <Card.Content class="pt-6">
            {#if devices.length === 0}
                <EmptyState title="Belum ada terminal POS" description="Daftarkan terminal POS untuk mendapatkan kode pairing perangkat." />
            {:else}
                <div tabindex="0" role="region" aria-label="Tabel terminal POS" class="overflow-x-auto">
                    <Table.Root>
                        <Table.Header>
                            <Table.Row>
                                <Table.Head>Kode</Table.Head>
                                <Table.Head>Nama &amp; Lokasi</Table.Head>
                                <Table.Head>Model</Table.Head>
                                <Table.Head>Versi App</Table.Head>
                                <Table.Head>Status</Table.Head>
                                <Table.Head>Terakhir Aktif (WIB)</Table.Head>
                                {#if perms.manage_operations}
                                    <Table.Head class="text-right">Aksi</Table.Head>
                                {/if}
                            </Table.Row>
                        </Table.Header>
                        <Table.Body>
                            {#each devices as d}
                                <Table.Row>
                                    <Table.Cell class="font-money font-semibold">{d.device_code}</Table.Cell>
                                    <Table.Cell>{d.name}<div class="text-xs text-muted-foreground">{d.branch_location}</div></Table.Cell>
                                    <Table.Cell>{d.model}</Table.Cell>
                                    <Table.Cell class="font-money text-xs">{d.app_version}</Table.Cell>
                                    <Table.Cell><Badge class={statusBadgeClass(d.status)}>{d.status}</Badge></Table.Cell>
                                    <Table.Cell class="text-xs text-muted-foreground">{d.last_seen_wib}</Table.Cell>
                                    {#if perms.manage_operations}
                                        <Table.Cell class="text-right">
                                            {#if d.status !== 'revoked'}
                                                <Button variant="destructive" size="sm" class="min-h-[36px]" onclick={() => (revokeTarget = d)}>Cabut Izin</Button>
                                            {:else}
                                                <span class="text-xs text-muted-foreground">Dicabut</span>
                                            {/if}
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
        <Dialog.Content class="sm:max-w-md">
            <Dialog.Header>
                <Dialog.Title>Daftarkan Terminal POS Baru</Dialog.Title>
                <Dialog.Description>Kode pairing akan ditampilkan satu kali setelah pendaftaran.</Dialog.Description>
            </Dialog.Header>
            <form onsubmit={submitDevice} class="space-y-4">
                <div class="space-y-1.5">
                    <Label for="dev_code">Kode Terminal</Label>
                    <Input id="dev_code" required placeholder="POS-02" bind:value={form.device_code} class="font-money min-h-[44px]" />
                </div>
                <div class="space-y-1.5">
                    <Label for="dev_name">Nama Terminal</Label>
                    <Input id="dev_name" required placeholder="Kasir Lantai 2" bind:value={form.name} class="min-h-[44px]" />
                </div>
                <div class="space-y-1.5">
                    <Label for="dev_model">Model Perangkat</Label>
                    <Input id="dev_model" bind:value={form.model} class="min-h-[44px]" />
                </div>
                <div class="space-y-1.5">
                    <Label for="dev_loc">Lokasi</Label>
                    <Input id="dev_loc" placeholder="Area Gerbang Masuk" bind:value={form.branch_location} class="min-h-[44px]" />
                </div>
                <Dialog.Footer>
                    <Button type="button" variant="outline" class="min-h-[44px]" onclick={() => (modalOpen = false)}>Batal</Button>
                    <Button type="submit" disabled={form.processing} class="min-h-[44px]">Buat Kode Pairing</Button>
                </Dialog.Footer>
            </form>
        </Dialog.Content>
    </Dialog.Root>

    <Dialog.Root open={revokeTarget !== null} onOpenChange={(o) => { if (!o) revokeTarget = null; }}>
        <Dialog.Content class="sm:max-w-sm">
            <Dialog.Header>
                <Dialog.Title>Cabut Izin {revokeTarget?.device_code}?</Dialog.Title>
                <Dialog.Description>Perangkat ini akan langsung diblokir pada permintaan API berikutnya.</Dialog.Description>
            </Dialog.Header>
            <Dialog.Footer>
                <Button type="button" variant="outline" class="min-h-[44px]" onclick={() => (revokeTarget = null)}>Batal</Button>
                <Button type="button" variant="destructive" class="min-h-[44px]" onclick={confirmRevoke}>Cabut Sekarang</Button>
            </Dialog.Footer>
        </Dialog.Content>
    </Dialog.Root>
</AppShell>
