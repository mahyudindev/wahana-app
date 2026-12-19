<script lang="ts">
    import { page, useForm } from '@inertiajs/svelte';
    import { toast } from 'svelte-sonner';
    import { Toaster } from '@/components/ui/sonner';
    import * as Card from '@/components/ui/card';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Checkbox } from '@/components/ui/checkbox';

    const playground = $derived((page.props as any).playground ?? { name: 'Playground Arena', logo_url: '/images/playground-logo.jpg' });

    const form = useForm({
        email: '',
        password: '',
        remember: false,
    });

    let isDark = $state(false);
    $effect(() => {
        if (typeof document !== 'undefined') {
            isDark = document.documentElement.classList.contains('dark');
        }
    });

    function submit(e: SubmitEvent): void {
        e.preventDefault();
        form.post('/login', {
            onError: (errors) => {
                const firstErr = Object.values(errors)[0];
                if (firstErr) {
                    toast.error(String(firstErr));
                }
            },
            onFinish: () => form.reset('password'),
        });
    }
</script>

<svelte:head>
    <title>Masuk | {playground.name}</title>
</svelte:head>

<Toaster
    theme={isDark ? 'dark' : 'light'}
    position="top-right"
    richColors
    closeButton
    duration={6000}
/>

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
                    <div class="space-y-2">
                        <Label for="email">Email Staf</Label>
                        <Input
                            id="email"
                            type="email"
                            autocomplete="email"
                            required
                            placeholder="nama@playground.id"
                            aria-invalid={!!form.errors.email}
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

                    <div class="flex items-center gap-2.5">
                        <Checkbox id="remember" bind:checked={form.remember} />
                        <Label for="remember" class="cursor-pointer text-sm font-normal">Ingat sesi di perangkat ini</Label>
                    </div>

                    <Button type="submit" disabled={form.processing} class="min-h-[44px] w-full text-sm font-semibold">
                        {form.processing ? 'Memverifikasi...' : 'Masuk Dashboard'}
                    </Button>
                </form>
            </Card.Content>
        </Card.Root>
    </main>
</div>
