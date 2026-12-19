<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import AppShell from '@/components/AppShell.svelte';
    import * as Card from '@/components/ui/card';
    import * as Table from '@/components/ui/table';
    import * as Dialog from '@/components/ui/dialog';
    import { Button } from '@/components/ui/button';
    import { Badge } from '@/components/ui/badge';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { statusBadgeClass } from '$lib/format';
    import UserPlus from '@lucide/svelte/icons/user-plus';

    let {
        staff,
        roles,
    }: {
        staff: Array<any>;
        roles: Array<{ value: string; label: string }>;
    } = $props();

    let modalOpen = $state(false);
    let editing = $state<any>(null);

    const form = useForm({
        name: '',
        email: '',
        phone: '',
        role: 'cashier',
        status: 'active',
        password: '',
        pin: '',
    });

    function openCreate(): void {
        editing = null;
        form.reset();
        form.role = 'cashier';
        form.status = 'active';
        modalOpen = true;
    }

    function openEdit(item: any): void {
        editing = item;
        form.name = item.name;
        form.email = item.email;
        form.phone = item.phone === '-' ? '' : item.phone;
        form.role = item.role;
        form.status = item.status;
        form.password = '';
        form.pin = '';
        modalOpen = true;
    }

    function submit(e: SubmitEvent): void {
        e.preventDefault();
        if (editing) {
            form.patch(`/staff/${editing.id}`, { onSuccess: () => (modalOpen = false) });
        } else {
            form.post('/staff', { onSuccess: () => (modalOpen = false) });
        }
    }
</script>

<AppShell title="Staf & Hak Akses" subtitle="Kelola akun Owner, Admin, Supervisor, Kasir, Operator, dan Auditor">
    <div class="flex justify-end">
        <Button class="min-h-[44px] gap-2" onclick={openCreate}>
            <UserPlus class="size-4" aria-hidden="true" />
            <span>Tambah Staf</span>
        </Button>
    </div>

    <Card.Root>
        <Card.Content class="pt-6">
            <div tabindex="0" role="region" aria-label="Tabel staf Playground" class="overflow-x-auto">
                <Table.Root>
                    <Table.Header>
                        <Table.Row>
                            <Table.Head>Nama</Table.Head>
                            <Table.Head>Email</Table.Head>
                            <Table.Head>Peran</Table.Head>
                            <Table.Head>Status</Table.Head>
                            <Table.Head>Login Terakhir (WIB)</Table.Head>
                            <Table.Head class="text-right">Aksi</Table.Head>
                        </Table.Row>
                    </Table.Header>
                    <Table.Body>
                        {#each staff as s}
                            <Table.Row>
                                <Table.Cell class="font-medium">{s.name}</Table.Cell>
                                <Table.Cell>{s.email}</Table.Cell>
                                <Table.Cell><Badge variant="secondary">{s.role_label}</Badge></Table.Cell>
                                <Table.Cell><Badge class={statusBadgeClass(s.status)}>{s.status}</Badge></Table.Cell>
                                <Table.Cell class="text-xs text-muted-foreground">{s.last_login_wib}</Table.Cell>
                                <Table.Cell class="text-right">
                                    <Button variant="outline" size="sm" class="min-h-[36px]" onclick={() => openEdit(s)}>Ubah</Button>
                                </Table.Cell>
                            </Table.Row>
                        {/each}
                    </Table.Body>
                </Table.Root>
            </div>
        </Card.Content>
    </Card.Root>

    <Dialog.Root bind:open={modalOpen}>
        <Dialog.Content class="sm:max-w-md">
            <Dialog.Header>
                <Dialog.Title>{editing ? `Ubah Akun ${editing.name}` : 'Tambah Akun Staf Baru'}</Dialog.Title>
            </Dialog.Header>
            <form onsubmit={submit} class="space-y-4">
                <div class="space-y-1.5">
                    <Label for="st_name">Nama Lengkap</Label>
                    <Input id="st_name" required bind:value={form.name} class="min-h-[44px]" />
                </div>
                {#if !editing}
                    <div class="space-y-1.5">
                        <Label for="st_email">Email</Label>
                        <Input id="st_email" type="email" required bind:value={form.email} class="min-h-[44px]" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="st_pass">Kata Sandi (Min. 8 Karakter)</Label>
                        <Input id="st_pass" type="password" required minlength={8} bind:value={form.password} class="min-h-[44px]" />
                    </div>
                {/if}
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="st_role">Peran</Label>
                        <select id="st_role" bind:value={form.role} class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                            {#each roles as r}
                                <option value={r.value}>{r.label}</option>
                            {/each}
                        </select>
                    </div>
                    {#if editing}
                        <div class="space-y-1.5">
                            <Label for="st_status">Status</Label>
                            <select id="st_status" bind:value={form.status} class="flex h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                                <option value="active">Aktif</option>
                                <option value="inactive">Nonaktif</option>
                            </select>
                        </div>
                    {/if}
                </div>
                <div class="space-y-1.5">
                    <Label for="st_pin">PIN Otorisasi 6 Digit (Untuk Supervisor/Owner)</Label>
                    <Input id="st_pin" type="password" inputmode="numeric" maxlength={6} placeholder="Opsional 6 digit angka" bind:value={form.pin} class="min-h-[44px]" />
                </div>
                <Dialog.Footer>
                    <Button type="button" variant="outline" class="min-h-[44px]" onclick={() => (modalOpen = false)}>Batal</Button>
                    <Button type="submit" disabled={form.processing} class="min-h-[44px]">Simpan</Button>
                </Dialog.Footer>
            </form>
        </Dialog.Content>
    </Dialog.Root>
</AppShell>
