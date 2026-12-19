<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import * as Sidebar from '@/components/ui/sidebar';
    import * as Alert from '@/components/ui/alert';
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

<Sidebar.Provider class="min-h-dvh w-full">
    <AppSidebar />

    <Sidebar.Inset class="min-w-0 w-full flex-1 bg-background text-foreground">
        <AppTopbar {title} {subtitle} {isDark} onToggleTheme={toggleTheme} />

        <div id="main-content" tabindex="-1" class="w-full flex-1 space-y-6 p-4 sm:p-6">
            {#if flash.success}
                <Alert.Root class="border-emerald-600/40 bg-emerald-50 text-emerald-950 dark:bg-emerald-950/50 dark:text-emerald-100">
                    <Alert.Title class="font-semibold">Berhasil</Alert.Title>
                    <Alert.Description>{flash.success}</Alert.Description>
                </Alert.Root>
            {/if}

            {#if flash.error}
                <Alert.Root variant="destructive">
                    <Alert.Title class="font-semibold">Perhatian</Alert.Title>
                    <Alert.Description>{flash.error}</Alert.Description>
                </Alert.Root>
            {/if}

            {#if flash.pairing_secret}
                <Alert.Root class="border-amber-500 bg-amber-50 text-slate-950 dark:bg-amber-950/60 dark:text-amber-100">
                    <Alert.Title class="font-bold">Kode Pairing Terminal POS (Tampil 1 Kali)</Alert.Title>
                    <Alert.Description class="mt-1 space-y-1">
                        <p>Masukkan kode berikut di aplikasi Flutter POS untuk mengaktifkan perangkat:</p>
                        <p class="font-money text-base font-bold">
                            Kode Terminal: {flash.pairing_secret.device_code} | Kode Pairing: {flash.pairing_secret.pairing_code}
                        </p>
                    </Alert.Description>
                </Alert.Root>
            {/if}

            {@render children()}
        </div>
    </Sidebar.Inset>
</Sidebar.Provider>
