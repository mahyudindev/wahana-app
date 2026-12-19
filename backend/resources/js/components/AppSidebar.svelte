<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import * as Sidebar from '@/components/ui/sidebar';
    import { useSidebar } from '@/components/ui/sidebar';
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
    import LogOut from '@lucide/svelte/icons/log-out';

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

    const sidebar = useSidebar();
    const user = $derived((page.props as any).auth?.user);
    const perms = $derived(user?.permissions ?? {});
    const playground = $derived((page.props as any).playground ?? { name: 'Playground Arena', logo_url: '/images/playground-logo.jpg' });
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

    function closeMobile(): void {
        if (sidebar.isMobile) {
            sidebar.setOpenMobile(false);
        }
    }

    function logout(): void {
        router.post('/logout');
    }
</script>

<Sidebar.Root collapsible="icon" aria-label="Navigasi dashboard">
    <Sidebar.Header class="border-b border-sidebar-border px-2 py-3">
        <Sidebar.Menu>
            <Sidebar.MenuItem>
                <Sidebar.MenuButton size="lg" tooltipContent={playground.name} class="hover:bg-sidebar-accent">
                    {#snippet child({ props })}
                        <a href="/dashboard" onclick={closeMobile} {...props}>
                            <img
                                src={playground.logo_url}
                                alt={playground.name}
                                width="36"
                                height="36"
                                class="size-8 shrink-0 rounded-lg border border-white/15 object-cover"
                            />
                            <div class="grid flex-1 text-left text-sm leading-tight">
                                <span class="truncate font-bold text-white">{playground.name}</span>
                                <span class="truncate text-xs text-slate-300">Cashless System</span>
                            </div>
                        </a>
                    {/snippet}
                </Sidebar.MenuButton>
            </Sidebar.MenuItem>
        </Sidebar.Menu>
    </Sidebar.Header>

    <Sidebar.Content>
        <nav aria-label={sidebar.isMobile ? 'Menu mobile' : 'Menu utama'} class="flex flex-1 flex-col">
            {#each navGroups as group}
                {@const visibleItems = group.items.filter((i) => i.show)}
                {#if visibleItems.length > 0}
                    <Sidebar.Group>
                        <Sidebar.GroupLabel class="text-xs font-semibold tracking-wide text-slate-300/80 uppercase">
                            {group.title}
                        </Sidebar.GroupLabel>
                        <Sidebar.GroupContent>
                            <Sidebar.Menu>
                                {#each visibleItems as item}
                                    {@const active = isActive(item.match)}
                                    <Sidebar.MenuItem>
                                        <Sidebar.MenuButton
                                            isActive={active}
                                            tooltipContent={item.label}
                                            class="min-h-[44px] rounded-lg px-2.5 text-slate-200 hover:bg-sidebar-accent hover:text-white data-[active=true]:bg-sidebar-primary data-[active=true]:font-semibold data-[active=true]:text-white"
                                        >
                                            {#snippet child({ props })}
                                                <a
                                                    href={item.href}
                                                    onclick={closeMobile}
                                                    aria-current={active ? 'page' : undefined}
                                                    {...props}
                                                >
                                                    <item.icon class="size-5 shrink-0" aria-hidden="true" />
                                                    <span>{item.label}</span>
                                                </a>
                                            {/snippet}
                                        </Sidebar.MenuButton>
                                    </Sidebar.MenuItem>
                                {/each}
                            </Sidebar.Menu>
                        </Sidebar.GroupContent>
                    </Sidebar.Group>
                {/if}
            {/each}
        </nav>
    </Sidebar.Content>

    <Sidebar.Footer class="border-t border-sidebar-border p-2">
        {#if user && (sidebar.open || sidebar.isMobile)}
            <div class="px-2 py-1.5">
                <p class="truncate text-sm font-semibold text-white">{user.name}</p>
                <p class="truncate text-xs text-slate-300">{user.role_label}</p>
            </div>
        {/if}
        <Sidebar.Menu>
            <Sidebar.MenuItem>
                <Sidebar.MenuButton
                    onclick={logout}
                    tooltipContent="Keluar"
                    aria-label="Keluar dari akun"
                    class="min-h-[44px] rounded-lg text-slate-200 hover:bg-sidebar-accent hover:text-white"
                >
                    <LogOut class="size-4 shrink-0" aria-hidden="true" />
                    <span>Keluar</span>
                </Sidebar.MenuButton>
            </Sidebar.MenuItem>
        </Sidebar.Menu>
    </Sidebar.Footer>

    <Sidebar.Rail />
</Sidebar.Root>
