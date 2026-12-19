<script lang="ts">
    import { page, useForm } from '@inertiajs/svelte';
    import * as Card from '@/components/ui/card';
    import * as Alert from '@/components/ui/alert';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';

    const playground = $derived((page.props as any).playground ?? { name: 'Playground Arena', logo_url: '/images/playground-logo.jpg' });

    const form = useForm({
        email: '',
        password: '',
        remember: false,
    });

    function submit(e: SubmitEvent): void {
        e.preventDefault();
        form.post('/login', {
            onFinish: () => form.reset('password'),
        });
    }
</script>

<svelte:head>
    <title>Masuk | {playground.name}</title>
</svelte:head>

<div class="flex min-h-dvh flex-col items-center justify-center bg-sidebar px-4 py-10">
    <main class="w-full max-w-md space-y-6">
        <div class="flex flex-col items-center text-center">
            <img
                src={playground.logo_url}
                alt={playground.name}
                width="96"
                height="96"
                fetchpriority="high"
                class="size-24 rounded-2xl border-2 border-white/15 object-cover shadow-md"
            />
            <h1 class="mt-4 text-2xl font-bold tracking-tight text-white">{playground.name}</h1>
            <p class="mt-1 text-sm text-slate-300">Masuk ke Dashboard Owner, Admin &amp; Kasir</p>
        </div>

        <Card.Root class="border-border bg-card shadow-lg">
            <Card.Header class="pb-4">
                <Card.Title class="text-lg">Masuk Akun Staf</Card.Title>
                <Card.Description>Gunakan email dan kata sandi akun Playground Anda.</Card.Description>
            </Card.Header>
            <Card.Content>
                <form onsubmit={submit} class="space-y-4">
                    {#if form.errors.email}
                        <Alert.Root variant="destructive">
                            <Alert.Description>{form.errors.email}</Alert.Description>
                        </Alert.Root>
                    {/if}

                    <div class="space-y-2">
                        <Label for="email">Email Staf</Label>
                        <Input
                            id="email"
                            type="email"
                            autocomplete="email"
                            required
                            placeholder="nama@playground.id"
                            bind:value={form.email}
                            class="min-h-[44px]"
                        />
                    </div>

                    <div class="space-y-2">
                        <Label for="password">Kata Sandi</Label>
                        <Input
                            id="password"
                            type="password"
                            autocomplete="current-password"
                            required
                            placeholder="Masukkan kata sandi"
                            bind:value={form.password}
                            class="min-h-[44px]"
                        />
                    </div>

                    <div class="flex items-center gap-2">
                        <input
                            id="remember"
                            type="checkbox"
                            bind:checked={form.remember}
                            class="size-4 rounded border-input accent-primary"
                        />
                        <Label for="remember" class="text-sm font-normal">Ingat sesi di perangkat ini</Label>
                    </div>

                    <Button type="submit" disabled={form.processing} class="min-h-[44px] w-full text-sm font-semibold">
                        {form.processing ? 'Memverifikasi...' : 'Masuk Dashboard'}
                    </Button>
                </form>
            </Card.Content>
        </Card.Root>
    </main>
</div>
