<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import * as Sidebar from '@/components/ui/sidebar';
    import { useSidebar } from '@/components/ui/sidebar';
    import * as DropdownMenu from '@/components/ui/dropdown-menu';
    import UserInfo from '@/components/UserInfo.svelte';
    import LayoutGrid from '@lucide/svelte/icons/layout-grid';
    import Clock from '@lucide/svelte/icons/clock';
    import Users from '@lucide/svelte/icons/users';
    import Wallet from '@lucide/svelte/icons/wallet';
    import ReceiptText from '@lucide/svelte/icons/receipt-text';
    import Ticket from '@lucide/svelte/icons/ticket';
    import BarChart3 from '@lucide/svelte/icons/bar-chart-3';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import MonitorSmartphone from '@lucide/svelte/icons/monitor-smartphone';
    import Settings from '@lucide/svelte/icons/settings';
    import ChevronsUpDown from '@lucide/svelte/icons/chevrons-up-down';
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
            title: 'Platform',
            items: [
                { label: 'Dashboard', href: '/dashboard', match: '/dashboard', icon: LayoutGrid, show: true },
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
                { label: 'Pengaturan & Audit', href: '/settings', match: '/settings', icon: Settings, show: !!perms.manage_settings },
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

    function openSettings(): void {
        closeMobile();
        router.visit('/settings');
    }

    function logout(): void {
        router.post('/logout');
    }
</script>

<Sidebar.Root collapsible="icon" variant="inset" aria-label="Navigasi dashboard">
    <Sidebar.Header>
        <Sidebar.Menu>
            <Sidebar.MenuItem>
                <Sidebar.MenuButton size="lg" tooltipContent={playground.name}>
                    {#snippet child({ props })}
                        <a href="/dashboard" onclick={closeMobile} {...props}>
                            <div class="flex aspect-square size-8 shrink-0 items-center justify-center overflow-hidden rounded-md border border-sidebar-border bg-sidebar-primary">
                                <img
                                    src={playground.logo_url}
                                    alt={playground.name}
                                    width="32"
                                    height="32"
                                    class="size-8 object-cover"
                                />
                            </div>
                            <div class="ml-1 grid flex-1 text-left text-sm leading-tight">
                                <span class="truncate font-semibold">{playground.name}</span>
                                <span class="truncate text-xs text-muted-foreground">Cashless Platform</span>
                            </div>
                        </a>
                    {/snippet}
                </Sidebar.MenuButton>
            </Sidebar.MenuItem>
        </Sidebar.Menu>
    </Sidebar.Header>

    <Sidebar.Content>
        <nav aria-label={sidebar.isMobile ? 'Menu mobile' : 'Menu utama'} class="flex flex-1 flex-col gap-1">
            {#each navGroups as group}
                {@const visibleItems = group.items.filter((i) => i.show)}
                {#if visibleItems.length > 0}
                    <Sidebar.Group class="px-2 py-1">
                        <Sidebar.GroupLabel>{group.title}</Sidebar.GroupLabel>
                        <Sidebar.GroupContent>
                            <Sidebar.Menu>
                                {#each visibleItems as item}
                                    {@const active = isActive(item.match)}
                                    <Sidebar.MenuItem>
                                        <Sidebar.MenuButton
                                            isActive={active}
                                            tooltipContent={item.label}
                                            class="min-h-[38px]"
                                        >
                                            {#snippet child({ props })}
                                                <a
                                                    href={item.href}
                                                    onclick={closeMobile}
                                                    aria-current={active ? 'page' : undefined}
                                                    {...props}
                                                >
                                                    <item.icon class="size-4 shrink-0" aria-hidden="true" />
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

    <Sidebar.Footer>
        <Sidebar.Menu>
            <Sidebar.MenuItem>
                <DropdownMenu.Root>
                    <DropdownMenu.Trigger>
                        {#snippet child({ props })}
                            <Sidebar.MenuButton
                                size="lg"
                                tooltipContent={user?.name ?? 'Akun'}
                                class="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground"
                                {...props}
                            >
                                <UserInfo {user} />
                                <ChevronsUpDown class="ml-auto size-4" aria-hidden="true" />
                            </Sidebar.MenuButton>
                        {/snippet}
                    </DropdownMenu.Trigger>
                    <DropdownMenu.Content
                        class="w-56 rounded-lg"
                        side={sidebar.state === 'collapsed' && !sidebar.isMobile ? 'right' : 'top'}
                        align="end"
                        sideOffset={4}
                    >
                        <DropdownMenu.Label class="p-0 font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                                <UserInfo {user} showEmail={true} />
                            </div>
                        </DropdownMenu.Label>
                        <DropdownMenu.Separator />
                        {#if perms.manage_settings}
                            <DropdownMenu.Group>
                                <DropdownMenu.Item onclick={openSettings}>
                                    <Settings class="mr-2 size-4" aria-hidden="true" />
                                    <span>Pengaturan &amp; Audit</span>
                                </DropdownMenu.Item>
                            </DropdownMenu.Group>
                            <DropdownMenu.Separator />
                        {/if}
                        <DropdownMenu.Item onclick={logout}>
                            <LogOut class="mr-2 size-4" aria-hidden="true" />
                            <span>Keluar dari akun</span>
                        </DropdownMenu.Item>
                    </DropdownMenu.Content>
                </DropdownMenu.Root>
            </Sidebar.MenuItem>
        </Sidebar.Menu>
    </Sidebar.Footer>

    <Sidebar.Rail />
</Sidebar.Root>
