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
    import Receipt from '@lucide/svelte/icons/receipt';
    import BarChart3 from '@lucide/svelte/icons/bar-chart-3';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import MonitorSmartphone from '@lucide/svelte/icons/monitor-smartphone';
    import Settings from '@lucide/svelte/icons/settings';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import ChevronsUpDown from '@lucide/svelte/icons/chevrons-up-down';
    import LogOut from '@lucide/svelte/icons/log-out';

    type SubItem = {
        label: string;
        href: string;
        tabKey: string;
    };

    type NavItem = {
        label: string;
        href: string;
        match: string;
        icon: any;
        show: boolean;
        children?: SubItem[];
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
    let openGroups = $state<Record<string, boolean>>({});

    const navGroups = $derived<NavGroup[]>([
        {
            title: 'Platform',
            items: [
                { label: 'Dashboard', href: '/dashboard', match: '/dashboard', icon: LayoutGrid, show: true },
                { label: 'Shift Kasir', href: '/shifts', match: '/shifts', icon: Clock, show: !!perms.operate_cashier || !!perms.view_reports },
                { label: 'Member & Kartu', href: '/members', match: '/members', icon: Users, show: !!perms.operate_cashier || !!perms.view_reports },
                { label: 'Wallet & Ledger', href: '/wallet', match: '/wallet', icon: Wallet, show: !!perms.operate_cashier || !!perms.view_reports },
                { label: 'Transaksi', href: '/transactions', match: '/transactions', icon: ReceiptText, show: true },
            ],
        },
        {
            title: 'Tiket & Keuangan',
            items: [
                { label: 'Paket & Tiket', href: '/tickets', match: '/tickets', icon: Ticket, show: true },
                { label: 'Pengeluaran', href: '/expenses', match: '/expenses', icon: Receipt, show: !!perms.view_reports },
                {
                    label: 'Laporan',
                    href: '/reports?tab=summary',
                    match: '/reports',
                    icon: BarChart3,
                    show: !!perms.view_reports,
                    children: [
                        { label: 'Ringkasan Laporan', href: '/reports?tab=summary', tabKey: 'summary' },
                        { label: 'Laporan Transaksi', href: '/reports?tab=transactions', tabKey: 'transactions' },
                        { label: 'Laporan Pengeluaran', href: '/reports?tab=expenses', tabKey: 'expenses' },
                    ],
                },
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

    function isSubActive(parentMatch: string, tabKey: string): boolean {
        if (!isActive(parentMatch)) return false;
        const query = currentUrl.split('?')[1] ?? '';
        const activeTab = new URLSearchParams(query).get('tab') ?? 'summary';
        return activeTab === tabKey;
    }

    function isGroupOpen(item: NavItem): boolean {
        if (openGroups[item.match] !== undefined) return openGroups[item.match];
        return isActive(item.match);
    }

    function toggleOrVisit(item: NavItem): void {
        if (sidebar.state === 'collapsed' && !sidebar.isMobile) {
            router.visit(item.href);
            return;
        }
        openGroups = { ...openGroups, [item.match]: !isGroupOpen(item) };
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

<Sidebar.Root collapsible="icon" variant="sidebar" class="border-r border-sidebar-border" aria-label="Navigasi dashboard">
    <Sidebar.Header class="border-b border-sidebar-border/80 px-2.5 py-2.5">
        <Sidebar.Menu>
            <Sidebar.MenuItem>
                <Sidebar.MenuButton
                    size="lg"
                    tooltipContent={playground.name}
                    class="h-10 rounded-lg bg-white/10 px-2 text-white hover:bg-white/15 hover:text-white data-active:bg-white/15"
                >
                    {#snippet child({ props })}
                        <a href="/dashboard" onclick={closeMobile} {...props}>
                            <div class="flex aspect-square size-7 shrink-0 items-center justify-center overflow-hidden rounded-md bg-white/15 ring-1 ring-white/25">
                                <img
                                    src={playground.logo_url}
                                    alt={playground.name}
                                    width="28"
                                    height="28"
                                    class="size-7 object-cover"
                                />
                            </div>
                            <div class="ml-0.5 grid flex-1 text-left text-[13px] leading-tight">
                                <span class="truncate font-semibold tracking-tight text-white">{playground.name}</span>
                                <span class="truncate text-[10px] text-[#b8d0ec]">Owner Monitoring</span>
                            </div>
                        </a>
                    {/snippet}
                </Sidebar.MenuButton>
            </Sidebar.MenuItem>
        </Sidebar.Menu>
    </Sidebar.Header>

    <Sidebar.Content class="py-1.5">
        <nav aria-label={sidebar.isMobile ? 'Menu mobile' : 'Menu utama'} class="flex flex-1 flex-col gap-0.5">
            {#each navGroups as group}
                {@const visibleItems = group.items.filter((i) => i.show)}
                {#if visibleItems.length > 0}
                    <Sidebar.Group class="px-2 py-1">
                        <Sidebar.GroupLabel class="h-7 px-2 text-xs font-medium tracking-wide text-[#b8d0ec]">
                            {group.title}
                        </Sidebar.GroupLabel>
                        <Sidebar.GroupContent>
                            <Sidebar.Menu class="gap-1">
                                {#each visibleItems as item}
                                    {@const active = isActive(item.match)}
                                    {#if item.children?.length}
                                        {@const expanded = isGroupOpen(item)}
                                        <Sidebar.MenuItem>
                                            <Sidebar.MenuButton
                                                isActive={active && !expanded}
                                                tooltipContent={item.label}
                                                aria-expanded={expanded}
                                                onclick={() => toggleOrVisit(item)}
                                                class="h-8 gap-2.5 rounded-md px-2 text-sm font-medium text-white max-lg:h-9 hover:bg-sidebar-accent hover:text-white data-active:bg-sidebar-primary data-active:font-medium data-active:text-white data-active:shadow-xs data-active:hover:bg-sidebar-primary data-active:hover:text-white [&_svg]:size-4"
                                            >
                                                <item.icon class="shrink-0" aria-hidden="true" />
                                                <span class="flex-1 truncate text-left">{item.label}</span>
                                                <ChevronRight
                                                    class="size-3.5! shrink-0 text-[#b8d0ec] transition-transform duration-150 {expanded ? 'rotate-90' : ''}"
                                                    aria-hidden="true"
                                                />
                                            </Sidebar.MenuButton>
                                            {#if expanded}
                                                <Sidebar.MenuSub class="mx-3 mt-1 gap-0.5 border-white/20 px-2 py-0.5">
                                                    {#each item.children as sub}
                                                        {@const subActive = isSubActive(item.match, sub.tabKey)}
                                                        <Sidebar.MenuSubItem>
                                                            <Sidebar.MenuSubButton
                                                                href={sub.href}
                                                                isActive={subActive}
                                                                onclick={closeMobile}
                                                                aria-current={subActive ? 'page' : undefined}
                                                                class="h-7 rounded-md px-2 text-[13px] font-medium text-[#dce8f7] max-lg:h-8 hover:bg-sidebar-accent hover:text-white data-active:bg-sidebar-primary data-active:text-white data-active:shadow-xs"
                                                            >
                                                                <span>{sub.label}</span>
                                                            </Sidebar.MenuSubButton>
                                                        </Sidebar.MenuSubItem>
                                                    {/each}
                                                </Sidebar.MenuSub>
                                            {/if}
                                        </Sidebar.MenuItem>
                                    {:else}
                                        <Sidebar.MenuItem>
                                            <Sidebar.MenuButton
                                                isActive={active}
                                                tooltipContent={item.label}
                                                class="h-8 gap-2.5 rounded-md px-2 text-sm font-medium text-white max-lg:h-9 hover:bg-sidebar-accent hover:text-white data-active:bg-sidebar-primary data-active:font-medium data-active:text-white data-active:shadow-xs data-active:hover:bg-sidebar-primary data-active:hover:text-white [&_svg]:size-4"
                                            >
                                                {#snippet child({ props })}
                                                    <a
                                                        href={item.href}
                                                        onclick={closeMobile}
                                                        aria-current={active ? 'page' : undefined}
                                                        {...props}
                                                    >
                                                        <item.icon class="shrink-0" aria-hidden="true" />
                                                        <span>{item.label}</span>
                                                    </a>
                                                {/snippet}
                                            </Sidebar.MenuButton>
                                        </Sidebar.MenuItem>
                                    {/if}
                                {/each}
                            </Sidebar.Menu>
                        </Sidebar.GroupContent>
                    </Sidebar.Group>
                {/if}
            {/each}
        </nav>
    </Sidebar.Content>

    <Sidebar.Footer class="border-t border-sidebar-border/80 px-2 py-2">
        <Sidebar.Menu>
            <Sidebar.MenuItem>
                <DropdownMenu.Root>
                    <DropdownMenu.Trigger>
                        {#snippet child({ props })}
                            <Sidebar.MenuButton
                                size="lg"
                                tooltipContent={user?.name ?? 'Akun'}
                                class="h-10 rounded-md px-2 text-white hover:bg-sidebar-accent hover:text-white data-[state=open]:bg-sidebar-accent data-[state=open]:text-white"
                                {...props}
                            >
                                <UserInfo {user} inverted={true} />
                                <ChevronsUpDown class="ml-auto size-3.5 text-[#b8d0ec]" aria-hidden="true" />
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
