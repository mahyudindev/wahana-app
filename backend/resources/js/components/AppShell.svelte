<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import * as Sheet from '@/components/ui/sheet';
    import * as Alert from '@/components/ui/alert';
    import { Button } from '@/components/ui/button';
    import { Badge } from '@/components/ui/badge';
    import LayoutDashboard from '@lucide/svelte/icons/layout-dashboard';
    import Clock from '@lucide/svelte/icons/clock';
    import Users from '@lucide/svelte/icons/users';
    import Wallet from '@lucide/svelte/icons/wallet';
    import ReceiptText from '@lucide/svelte/icons/receipt-text';
    import Ticket from '@lucide/svelte/icons/ticket';
    import BarChart3 from '@lucide/svelte/icons/bar-chart-3';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import MonitorSmartphone from '@lucide/svelte/icons/monitor-smartphone';
    import Settings2 from '@lucide/svelte/icons/settings-2';
    import Menu from '@lucide/svelte/icons/menu';
    import PanelLeftClose from '@lucide/svelte/icons/panel-left-close';
    import PanelLeftOpen from '@lucide/svelte/icons/panel-left-open';
    import Sun from '@lucide/svelte/icons/sun';
    import Moon from '@lucide/svelte/icons/moon';
    import LogOut from '@lucide/svelte/icons/log-out';
    import type { Snippet } from 'svelte';

    type NavItem = {
        label: string;
        href: string;
        match: string;
        icon: any;
        show: boolean;
    };

    type NavGroup = {
        title: string;
        items: NavItem[];
    };

    let {
        title,
        subtitle = '',
        children,
    }: {
        title: string;
        subtitle?: string;
        children: Snippet;
    } = $props();

    let collapsed = $state(false);
    let mobileOpen = $state(false);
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

    const user = $derived((page.props as any).auth?.user);
    const perms = $derived(user?.permissions ?? {});
    const playground = $derived((page.props as any).playground ?? { name: 'Playground Arena', logo_url: '/images/playground-logo.jpg' });
    const flash = $derived((page.props as any).flash ?? {});
    const currentUrl = $derived(page.url ?? '/dashboard');

    const navGroups = $derived<NavGroup[]>([
        {
            title: 'Operasional',
            items: [
                { label: 'Dashboard', href: '/dashboard', match: '/dashboard', icon: LayoutDashboard, show: true },
                { label: 'Shift Kasir', href: '/shifts', match: '/shifts', icon: Clock, show: !!perms.operate_cashier },
                { label: 'Member & Kartu', href: '/members', match: '/members', icon: Users, show: !!perms.operate_cashier || !!perms.view_reports },
                { label: 'Wallet & Top-Up', href: '/wallet', match: '/wallet', icon: Wallet, show: !!perms.operate_cashier || !!perms.view_reports },
                { label: 'Transaksi', href: '/transactions', match: '/transactions', icon: ReceiptText, show: true },
            ],
        },
        {
            title: 'Wahana & Laporan',
            items: [
                { label: 'Wahana', href: '/wahana', match: '/wahana', icon: Ticket, show: true },
                { label: 'Laporan PDF/Excel', href: '/reports', match: '/reports', icon: BarChart3, show: !!perms.view_reports },
            ],
        },
        {
            title: 'Administrasi',
            items: [
                { label: 'Terminal POS', href: '/devices', match: '/devices', icon: MonitorSmartphone, show: !!perms.manage_operations || !!perms.approve_refund },
                { label: 'Staf & Akses', href: '/staff', match: '/staff', icon: ShieldCheck, show: !!perms.manage_staff },
                { label: 'Pengaturan & Audit', href: '/settings', match: '/settings', icon: Settings2, show: !!perms.manage_settings },
            ],
        },
    ]);

    function isActive(match: string): boolean {
        return currentUrl === match || currentUrl.startsWith(match + '/') || currentUrl.startsWith(match + '?');
    }

    function logout(): void {
        router.post('/logout');
    }
</script>

<svelte:head>
    <title>{title} | {playground.name}</title>
</svelte:head>

<div class="flex min-h-dvh w-full bg-background text-foreground">
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-primary focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-primary-foreground"
    >
        Skip ke konten utama
    </a>

    <!-- Desktop Sidebar -->
    <aside
        class="hidden lg:flex lg:shrink-0 lg:flex-col bg-sidebar text-sidebar-foreground border-r border-sidebar-border transition-[width] duration-200 {collapsed ? 'w-[76px]' : 'w-64'}"
        aria-label="Navigasi desktop"
    >
        <div class="flex h-16 items-center justify-between gap-2 border-b border-sidebar-border px-3">
            <a href="/dashboard" class="flex min-w-0 items-center gap-2.5 rounded-md p-1">
                <img
                    src={playground.logo_url}
                    alt={playground.name}
                    width="38"
                    height="38"
                    class="size-9.5 shrink-0 rounded-lg object-cover border border-white/15"
                />
                {#if !collapsed}
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-white">{playground.name}</p>
                        <p class="truncate text-xs text-slate-300">Cashless System</p>
                    </div>
                {/if}
            </a>
            <button
                type="button"
                onclick={() => (collapsed = !collapsed)}
                aria-expanded={!collapsed}
                aria-label={collapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'}
                class="flex size-9 shrink-0 items-center justify-center rounded-md text-slate-200 hover:bg-sidebar-accent hover:text-white"
            >
                {#if collapsed}
                    <PanelLeftOpen class="size-4" aria-hidden="true" />
                {:else}
                    <PanelLeftClose class="size-4" aria-hidden="true" />
                {/if}
            </button>
        </div>

        <nav aria-label="Menu utama" class="flex-1 space-y-5 overflow-y-auto px-2.5 py-4">
            {#each navGroups as group}
                {@const visibleItems = group.items.filter((i) => i.show)}
                {#if visibleItems.length > 0}
                    <div class="space-y-1">
                        {#if !collapsed}
                            <p class="px-2.5 text-xs font-semibold tracking-wide text-slate-300/80 uppercase">
                                {group.title}
                            </p>
                        {/if}
                        <ul class="space-y-1">
                            {#each visibleItems as item}
                                {@const active = isActive(item.match)}
                                <li>
                                    <a
                                        href={item.href}
                                        aria-label={collapsed ? item.label : undefined}
                                        aria-current={active ? 'page' : undefined}
                                        class="flex min-h-[44px] items-center gap-3 rounded-lg px-2.5 py-2 text-sm font-medium transition-colors {active
                                            ? 'bg-sidebar-primary text-white shadow-xs'
                                            : 'text-slate-200 hover:bg-sidebar-accent hover:text-white'} {collapsed ? 'justify-center px-0' : ''}"
                                    >
                                        <item.icon class="size-5 shrink-0" aria-hidden="true" />
                                        {#if !collapsed}
                                            <span class="truncate">{item.label}</span>
                                        {/if}
                                    </a>
                                </li>
                            {/each}
                        </ul>
                    </div>
                {/if}
            {/each}
        </nav>

        <div class="border-t border-sidebar-border p-3">
            {#if !collapsed && user}
                <div class="mb-2.5 px-1">
                    <p class="truncate text-sm font-semibold text-white">{user.name}</p>
                    <p class="truncate text-xs text-slate-300">{user.role_label}</p>
                </div>
            {/if}
            <button
                type="button"
                onclick={logout}
                aria-label="Keluar dari akun"
                class="flex min-h-[44px] w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm font-medium text-slate-200 hover:bg-sidebar-accent hover:text-white {collapsed ? 'justify-center px-0' : ''}"
            >
                <LogOut class="size-4 shrink-0" aria-hidden="true" />
                {#if !collapsed}
                    <span>Keluar</span>
                {/if}
            </button>
        </div>
    </aside>

    <!-- Main Column -->
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-30 flex min-h-16 items-center justify-between gap-3 border-b border-border bg-card/95 px-4 py-2 backdrop-blur-xs sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <!-- Mobile Drawer Trigger -->
                <div class="lg:hidden">
                    <Sheet.Root bind:open={mobileOpen}>
                        <Sheet.Trigger>
                            {#snippet child({ props })}
                                <Button
                                    variant="outline"
                                    class="min-h-[44px] gap-2 px-3"
                                    aria-label="Buka menu navigasi"
                                    {...props}
                                >
                                    <Menu class="size-4" aria-hidden="true" />
                                    <span class="text-sm font-medium">Menu</span>
                                </Button>
                            {/snippet}
                        </Sheet.Trigger>
                        <Sheet.Content side="left" class="w-[280px] bg-sidebar p-0 text-sidebar-foreground border-sidebar-border">
                            <Sheet.Header class="border-b border-sidebar-border p-4 text-left">
                                <div class="flex items-center gap-3">
                                    <img
                                        src={playground.logo_url}
                                        alt={playground.name}
                                        width="36"
                                        height="36"
                                        class="size-9 rounded-lg object-cover border border-white/15"
                                    />
                                    <div>
                                        <Sheet.Title class="text-sm font-bold text-white">{playground.name}</Sheet.Title>
                                        <Sheet.Description class="text-xs text-slate-300">Navigasi Dashboard</Sheet.Description>
                                    </div>
                                </div>
                            </Sheet.Header>
                            <nav aria-label="Menu mobile" class="flex-1 space-y-5 overflow-y-auto p-3">
                                {#each navGroups as group}
                                    {@const visibleItems = group.items.filter((i) => i.show)}
                                    {#if visibleItems.length > 0}
                                        <div class="space-y-1">
                                            <p class="px-2.5 text-xs font-semibold tracking-wide text-slate-300/80 uppercase">
                                                {group.title}
                                            </p>
                                            <ul class="space-y-1">
                                                {#each visibleItems as item}
                                                    {@const active = isActive(item.match)}
                                                    <li>
                                                        <a
                                                            href={item.href}
                                                            onclick={() => (mobileOpen = false)}
                                                            aria-current={active ? 'page' : undefined}
                                                            class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {active
                                                                ? 'bg-sidebar-primary text-white'
                                                                : 'text-slate-200 hover:bg-sidebar-accent hover:text-white'}"
                                                        >
                                                            <item.icon class="size-5 shrink-0" aria-hidden="true" />
                                                            <span>{item.label}</span>
                                                        </a>
                                                    </li>
                                                {/each}
                                            </ul>
                                        </div>
                                    {/if}
                                {/each}
                            </nav>
                            <div class="border-t border-sidebar-border p-3">
                                <button
                                    type="button"
                                    onclick={logout}
                                    class="flex min-h-[44px] w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-slate-200 hover:bg-sidebar-accent hover:text-white"
                                >
                                    <LogOut class="size-4 shrink-0" aria-hidden="true" />
                                    <span>Keluar ({user?.name})</span>
                                </button>
                            </div>
                        </Sheet.Content>
                    </Sheet.Root>
                </div>

                <div class="min-w-0">
                    <h1 class="text-lg font-bold tracking-tight text-foreground sm:text-xl">{title}</h1>
                    {#if subtitle}
                        <p class="hidden text-xs text-muted-foreground sm:block">{subtitle}</p>
                    {/if}
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                {#if user}
                    <Badge variant="secondary" class="hidden sm:inline-flex">
                        {user.role_label}
                    </Badge>
                {/if}
                <Button
                    variant="outline"
                    class="min-h-[44px] min-w-[44px] gap-2 px-3"
                    onclick={toggleTheme}
                    aria-label={isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'}
                >
                    {#if isDark}
                        <Sun class="size-4" aria-hidden="true" />
                        <span class="hidden md:inline text-xs">Terang</span>
                    {:else}
                        <Moon class="size-4" aria-hidden="true" />
                        <span class="hidden md:inline text-xs">Gelap</span>
                    {/if}
                </Button>
            </div>
        </header>

        <main id="main-content" tabindex="-1" class="mx-auto w-full max-w-[1440px] flex-1 space-y-6 p-4 sm:p-6">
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
        </main>
    </div>
</div>
