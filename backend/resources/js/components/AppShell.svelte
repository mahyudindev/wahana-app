<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import { toast } from 'svelte-sonner';
    import { Toaster } from '@/components/ui/sonner';
    import * as Sidebar from '@/components/ui/sidebar';
    import * as Alert from '@/components/ui/alert';
    import { Button } from '@/components/ui/button';
    import AppSidebar from '@/components/AppSidebar.svelte';
    import AppTopbar from '@/components/AppTopbar.svelte';
    import type { Snippet } from 'svelte';

    let {
        title,
        subtitle = '',
        children,
    }: {
        title: string;
        subtitle?: string;
        children: Snippet;
    } = $props();

    let isDark = $state(false);
    let lastFlashKey = '';
    let lastErrorsKey = '';

    $effect(() => {
        if (typeof document !== 'undefined') {
            isDark = document.documentElement.classList.contains('dark');
        }
    });

    function toggleTheme(): void {
        isDark = !isDark;
        document.documentElement.classList.toggle('dark', isDark);
        try {
            localStorage.setItem('playground-theme', isDark ? 'dark' : 'light');
        } catch {}
    }

    const playground = $derived((page.props as any).playground ?? { name: 'Playground Arena', logo_url: '/images/playground-logo.jpg' });
    const flash = $derived((page.props as any).flash ?? {});

    $effect(() => {
        const f = (page.props as any).flash;
        if (!f || (!f.success && !f.error && !f.pairing_secret)) return;
        const key = `${f.id ?? ''}|${f.success ?? ''}|${f.error ?? ''}`;
        if (key === lastFlashKey) return;
        lastFlashKey = key;

        if (f.success) {
            toast.success(String(f.success));
        }
        if (f.error) {
            toast.error(String(f.error));
        }
        if (f.pairing_secret) {
            toast.info(
                `Terminal ${f.pairing_secret.device_code} aktif. Kode pairing: ${f.pairing_secret.pairing_code}`,
                { duration: 10000 }
            );
        }
    });

    $effect(() => {
        const errs = (page.props as any).errors as Record<string, string> | undefined;
        if (!errs) return;
        const messages = Object.values(errs).filter(Boolean);
        if (messages.length === 0) {
            lastErrorsKey = '';
            return;
        }
        const errKey = `${page.url}|${messages.join('|')}`;
        if (errKey === lastErrorsKey) return;
        lastErrorsKey = errKey;
        toast.error(String(messages[0]));
    });

    async function copyPairingSecret(): Promise<void> {
        if (!flash.pairing_secret) return;
        try {
            await navigator.clipboard.writeText(
                `${flash.pairing_secret.device_code} / ${flash.pairing_secret.pairing_code}`
            );
            toast.success('Kode terminal dan pairing berhasil disalin.');
        } catch {
            toast.info('Salin kode pairing secara manual.');
        }
    }
</script>

<svelte:head>
    <title>{title} | {playground.name}</title>
</svelte:head>

<a
    href="#main-content"
    class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-primary focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-primary-foreground"
>
    Skip ke konten utama
</a>

<Toaster
    theme={isDark ? 'dark' : 'light'}
    position="top-right"
    richColors
    closeButton
    duration={6000}
/>

<Sidebar.Provider class="min-h-dvh w-full">
    <AppSidebar />

    <Sidebar.Inset class="min-w-0 w-full flex-1 bg-background text-foreground">
        <AppTopbar {title} {subtitle} {isDark} onToggleTheme={toggleTheme} />

        <div id="main-content" tabindex="-1" class="w-full flex-1 space-y-6 p-4 sm:p-6">
            {#if flash.pairing_secret}
                <Alert.Root class="border-amber-500 bg-amber-50 text-slate-950 dark:bg-amber-950/60 dark:text-amber-100">
                    <Alert.Title class="font-bold">Kode Pairing Terminal POS (Tampil 1 Kali)</Alert.Title>
                    <Alert.Description class="mt-1 flex flex-wrap items-center justify-between gap-3">
                        <div class="space-y-1">
                            <p>Masukkan kode berikut di aplikasi Flutter POS untuk mengaktifkan perangkat:</p>
                            <p class="font-money text-base font-bold">
                                Kode Terminal: {flash.pairing_secret.device_code} | Kode Pairing: {flash.pairing_secret.pairing_code}
                            </p>
                        </div>
                        <Button type="button" variant="outline" size="sm" onclick={copyPairingSecret}>
                            Salin Kode
                        </Button>
                    </Alert.Description>
                </Alert.Root>
            {/if}

            {@render children()}
        </div>
    </Sidebar.Inset>
</Sidebar.Provider>
