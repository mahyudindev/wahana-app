<script lang="ts">
    import { page, useForm } from '@inertiajs/svelte';
    import { toast } from 'svelte-sonner';
    import { Toaster } from '@/components/ui/sonner';
    import { Button } from '@/components/ui/button';
    import { Checkbox } from '@/components/ui/checkbox';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import InputError from '@/components/InputError.svelte';

    const playground = $derived((page.props as any).playground ?? { name: 'Playground Arena', logo_url: '/images/playground-logo.jpg' });

    const form = useForm({
        email: '',
        password: '',
        remember: false,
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
    <title>Masuk - {playground.name}</title>
</svelte:head>

<Toaster
    theme="light"
    position="top-right"
    richColors
    closeButton
    duration={6000}
/>

<div class="flex min-h-svh flex-col items-center justify-center gap-6 bg-[#f8fafc] p-6 md:p-10">
    <main class="w-full max-w-sm rounded-2xl border border-border bg-card p-8 shadow-[0_4px_20px_rgba(18,65,124,0.08)]">
        <div class="flex flex-col gap-8">
            <div class="flex flex-col items-center gap-4">
                <div class="flex size-12 items-center justify-center overflow-hidden rounded-xl border border-border shadow-xs">
                    <img
                        src={playground.logo_url}
                        alt={playground.name}
                        width="48"
                        height="48"
                        fetchpriority="high"
                        class="size-12 object-cover"
                    />
                </div>
                <div class="space-y-1.5 text-center">
                    <h1 class="text-xl font-medium tracking-tight text-foreground">Masuk ke {playground.name}</h1>
                    <p class="text-center text-sm text-muted-foreground">
                        Masukkan email dan kata sandi akun staf Anda
                    </p>
                </div>
            </div>

            <form onsubmit={submit} class="flex flex-col gap-5">
                <div class="grid gap-2">
                    <Label for="email">Email Staf</Label>
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        autocomplete="email"
                        required
                        placeholder="nama@playground.id"
                        aria-invalid={!!form.errors.email}
                        bind:value={form.email}
                        class="min-h-[40px]"
                    />
                    <InputError message={form.errors.email} />
                </div>

                <div class="grid gap-2">
                    <Label for="password">Kata Sandi</Label>
                    <PasswordInput
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        required
                        placeholder="Masukkan kata sandi"
                        bind:value={form.password}
                        class="min-h-[40px]"
                    />
                    <InputError message={form.errors.password} />
                </div>

                <div class="flex items-center space-x-2.5">
                    <Checkbox id="remember" bind:checked={form.remember} />
                    <Label for="remember" class="cursor-pointer text-sm font-normal">
                        Ingat sesi di perangkat ini
                    </Label>
                </div>

                <Button type="submit" disabled={form.processing} class="mt-2 min-h-[40px] w-full">
                    {#if form.processing}
                        <Spinner class="mr-2" />
                    {/if}
                    {form.processing ? 'Memverifikasi...' : 'Masuk Dashboard'}
                </Button>
            </form>
        </div>
    </main>
</div>
