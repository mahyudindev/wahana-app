<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import AppShell from '@/components/AppShell.svelte';
    import * as Card from '@/components/ui/card';
    import * as Table from '@/components/ui/table';
    import * as Tabs from '@/components/ui/tabs';
    import { Button } from '@/components/ui/button';
    import { Badge } from '@/components/ui/badge';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Textarea } from '@/components/ui/textarea';

    let {
        settings,
        auditLogs,
    }: {
        settings: any;
        auditLogs: Array<any>;
    } = $props();

    const form = useForm({
        playground_name: settings.playground_name,
        playground_address: settings.playground_address ?? '',
        playground_phone: settings.playground_phone ?? '',
        receipt_footer: settings.receipt_footer,
        card_issuance_fee: String(settings.card_issuance_fee),
        card_replacement_fee: String(settings.card_replacement_fee),
        max_wallet_balance: String(settings.max_wallet_balance),
        daily_tx_limit_per_card: String(settings.daily_tx_limit_per_card),
        daily_spend_limit_per_card: String(settings.daily_spend_limit_per_card),
        min_app_version: settings.min_app_version,
        allow_manual_noncash_topup: Boolean(settings.allow_manual_noncash_topup),
        default_printer_mode: settings.default_printer_mode ?? 'bluetooth',
        receipt_paper_width: String(settings.receipt_paper_width ?? 58),
        auto_print_receipt: Boolean(settings.auto_print_receipt ?? true),
        receipt_copies: String(settings.receipt_copies ?? 1),
    });

    function submit(e: SubmitEvent): void {
        e.preventDefault();
        form.patch('/settings');
    }
</script>

<AppShell title="Pengaturan & Audit Log" subtitle="Atur profil playground, harga kartu custom (gratis/berbayar), limit transaksi, dan jejak audit">
    <Tabs.Root value="general" class="space-y-4">
        <Tabs.List class="flex h-auto flex-wrap justify-start gap-1">
            <Tabs.Trigger value="general" class="min-h-[40px]">Profil, Tarif Kartu &amp; Limit</Tabs.Trigger>
            <Tabs.Trigger value="audit" class="min-h-[40px]">Audit Logs ({auditLogs.length})</Tabs.Trigger>
        </Tabs.List>

        <Tabs.Content value="general">
            <Card.Root>
                <Card.Header>
                    <Card.Title>Konfigurasi Sistem &amp; Tarif Kartu NFC</Card.Title>
                    <Card.Description>Setel 0 pada biaya kartu jika kartu member gratis, atau isi nominal rupiah jika berbayar.</Card.Description>
                </Card.Header>
                <Card.Content>
                    <form onsubmit={submit} class="space-y-6">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <Label for="set_name">Nama Playground</Label>
                                <Input id="set_name" required bind:value={form.playground_name} class="min-h-[44px]" />
                            </div>
                            <div class="space-y-1.5">
                                <Label for="set_phone">Nomor Telepon</Label>
                                <Input id="set_phone" bind:value={form.playground_phone} class="min-h-[44px]" />
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="set_addr">Alamat Playground</Label>
                            <Input id="set_addr" bind:value={form.playground_address} class="min-h-[44px]" />
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div class="space-y-1.5">
                                <Label for="set_issue_fee">Biaya Kartu Baru (IDR, 0 = Gratis)</Label>
                                <Input id="set_issue_fee" type="number" min="0" required bind:value={form.card_issuance_fee} class="font-money min-h-[44px]" />
                            </div>
                            <div class="space-y-1.5">
                                <Label for="set_replace_fee">Biaya Ganti Kartu Hilang (IDR)</Label>
                                <Input id="set_replace_fee" type="number" min="0" required bind:value={form.card_replacement_fee} class="font-money min-h-[44px]" />
                            </div>
                            <div class="space-y-1.5">
                                <Label for="set_max_bal">Batas Maks. Saldo Wallet (IDR)</Label>
                                <Input id="set_max_bal" type="number" min="10000" required bind:value={form.max_wallet_balance} class="font-money min-h-[44px]" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div class="space-y-1.5">
                                <Label for="set_daily_tx">Maks. Tap Harian per Kartu</Label>
                                <Input id="set_daily_tx" type="number" min="1" required bind:value={form.daily_tx_limit_per_card} class="font-money min-h-[44px]" />
                            </div>
                            <div class="space-y-1.5">
                                <Label for="set_daily_spend">Maks. Belanja Harian per Kartu (IDR)</Label>
                                <Input id="set_daily_spend" type="number" min="1000" required bind:value={form.daily_spend_limit_per_card} class="font-money min-h-[44px]" />
                            </div>
                            <div class="space-y-1.5">
                                <Label for="set_min_ver">Versi Minimum POS APK</Label>
                                <Input id="set_min_ver" required bind:value={form.min_app_version} class="font-money min-h-[44px]" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div class="space-y-1.5">
                                <Label for="set_printer_mode">Mode Default Printer Thermal POS</Label>
                                <select id="set_printer_mode" bind:value={form.default_printer_mode} class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                                    <option value="bluetooth">Bluetooth Thermal ESC/POS</option>
                                    <option value="mpos332">Built-in Blueprint mPOS332</option>
                                    <option value="none">Nonaktif / Preview Saja</option>
                                </select>
                            </div>
                            <div class="space-y-1.5">
                                <Label for="set_paper_width">Lebar Kertas Thermal</Label>
                                <select id="set_paper_width" bind:value={form.receipt_paper_width} class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                                    <option value="58">58 mm (32 Karakter)</option>
                                    <option value="80">80 mm (48 Karakter)</option>
                                </select>
                            </div>
                            <div class="space-y-1.5">
                                <Label for="set_copies">Jumlah Salinan Struk</Label>
                                <select id="set_copies" bind:value={form.receipt_copies} class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                                    <option value="1">1 Lembar</option>
                                    <option value="2">2 Lembar</option>
                                    <option value="3">3 Lembar</option>
                                </select>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="set_footer">Footer Struk Thermal</Label>
                            <Textarea id="set_footer" rows={2} required bind:value={form.receipt_footer} />
                        </div>

                        <div class="flex flex-col gap-3 sm:flex-row sm:gap-6">
                            <div class="flex items-center gap-2">
                                <input
                                    id="set_noncash"
                                    type="checkbox"
                                    bind:checked={form.allow_manual_noncash_topup}
                                    class="size-4 rounded border-input accent-primary"
                                />
                                <Label for="set_noncash">Izinkan pencatatan top-up non-tunai manual di kasir</Label>
                            </div>
                            <div class="flex items-center gap-2">
                                <input
                                    id="set_autoprint"
                                    type="checkbox"
                                    bind:checked={form.auto_print_receipt}
                                    class="size-4 rounded border-input accent-primary"
                                />
                                <Label for="set_autoprint">Cetak struk otomatis setelah transaksi POS berhasil</Label>
                            </div>
                        </div>

                        <Button type="submit" disabled={form.processing} class="min-h-[44px]">
                            {form.processing ? 'Menyimpan...' : 'Simpan Pengaturan'}
                        </Button>
                    </form>
                </Card.Content>
            </Card.Root>
        </Tabs.Content>

        <Tabs.Content value="audit">
            <Card.Root>
                <Card.Content class="pt-6">
                    <div tabindex="0" role="region" aria-label="Tabel audit logs" class="overflow-x-auto">
                        <Table.Root>
                            <Table.Header>
                                <Table.Row>
                                    <Table.Head>Waktu (WIB)</Table.Head>
                                    <Table.Head>Aksi</Table.Head>
                                    <Table.Head>Aktor</Table.Head>
                                    <Table.Head>Entitas</Table.Head>
                                    <Table.Head>Detail</Table.Head>
                                </Table.Row>
                            </Table.Header>
                            <Table.Body>
                                {#each auditLogs as a}
                                    <Table.Row>
                                        <Table.Cell class="text-xs text-muted-foreground">{a.created_at_wib}</Table.Cell>
                                        <Table.Cell><Badge variant="secondary">{a.action}</Badge></Table.Cell>
                                        <Table.Cell>{a.actor_name}</Table.Cell>
                                        <Table.Cell class="font-money text-xs">{a.entity_type}</Table.Cell>
                                        <Table.Cell class="font-money text-xs max-w-md truncate">{JSON.stringify(a.metadata)}</Table.Cell>
                                    </Table.Row>
                                {/each}
                            </Table.Body>
                        </Table.Root>
                    </div>
                </Card.Content>
            </Card.Root>
        </Tabs.Content>
    </Tabs.Root>
</AppShell>
