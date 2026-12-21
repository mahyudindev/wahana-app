<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import * as Sidebar from '@/components/ui/sidebar';
    import { useSidebar } from '@/components/ui/sidebar';
    import * as Avatar from '@/components/ui/avatar';
    import * as DropdownMenu from '@/components/ui/dropdown-menu';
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

    const initials = $derived.by(() => {
        const name = String(user?.name ?? 'PG').trim();
        const parts = name.split(/\s+/).slice(0, 2);
        return parts.map((p) => p[0]?.toUpperCase() ?? '').join('') || 'PG';
    });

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
                <Sidebar.MenuButton size="lg" tooltipContent={playground.name} class="hover:bg-zinc-200/60">
                    {#snippet child({ props })}
                        <a href="/dashboard" onclick={closeMobile} {...props}>
                            <img
                                src={playground.logo_url}
                                alt={playground.name}
                                width="36"
                                height="36"
                                class="size-8 shrink-0 rounded-md border border-border object-cover"
                            />
                            <div class="grid flex-1 text-left text-sm leading-tight">
                                <span class="truncate font-bold text-foreground">{playground.name}</span>
                                <span class="truncate text-xs text-muted-foreground">Cashless Platform</span>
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
                        <Sidebar.GroupLabel class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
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
                                            class="min-h-[40px] rounded-md border border-transparent px-2.5 text-muted-foreground hover:bg-zinc-200/60 hover:text-foreground data-[active=true]:border-border data-[active=true]:bg-white data-[active=true]:font-semibold data-[active=true]:text-foreground data-[active=true]:shadow-2xs data-[active=true]:[&_svg]:text-violet-700"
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

    <Sidebar.Footer class="space-y-2 border-t border-sidebar-border p-2">
        {#if sidebar.open || sidebar.isMobile}
            <div class="flex items-center justify-between rounded-md border border-border bg-white px-2.5 py-2">
                <span class="text-xs font-medium text-foreground">Cashless POS</span>
                <Badge variant="outline" class="border-emerald-300 bg-emerald-50 text-[10px] font-semibold text-emerald-700">
                    LIVE
                </Badge>
            </div>
        {/if}

        <Sidebar.Menu>
            <Sidebar.MenuItem>
                <DropdownMenu.Root>
                    <DropdownMenu.Trigger>
                        {#snippet child({ props })}
                            <Sidebar.MenuButton
                                size="lg"
                                tooltipContent={user?.name ?? 'Akun'}
                                class="hover:bg-zinc-200/60 data-[state=open]:bg-zinc-200/60"
                                {...props}
                            >
                                <Avatar.Root size="sm" class="rounded-md">
                                    <Avatar.Fallback class="rounded-md bg-zinc-200 text-xs font-semibold text-zinc-900">
                                        {initials}
                                    </Avatar.Fallback>
                                </Avatar.Root>
                                <div class="grid flex-1 text-left text-xs leading-tight">
                                    <span class="truncate font-semibold text-foreground">{user?.name ?? 'Staf'}</span>
                                    <span class="truncate text-muted-foreground">{user?.role_label ?? '-'}</span>
                                </div>
                                <ChevronsUpDown class="ml-auto size-4 text-muted-foreground" aria-hidden="true" />
                            </Sidebar.MenuButton>
                        {/snippet}
                    </DropdownMenu.Trigger>
                    <DropdownMenu.Content side="top" align="end" class="w-56">
                        <DropdownMenu.Label class="font-normal">
                            <div class="flex flex-col space-y-1">
                                <p class="text-sm font-semibold leading-none">{user?.name ?? 'Staf'}</p>
                                <p class="text-xs text-muted-foreground leading-none">{user?.email ?? ''}</p>
                            </div>
                        </DropdownMenu.Label>
                        <DropdownMenu.Separator />
                        <DropdownMenu.Item onclick={logout} class="text-destructive focus:text-destructive">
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
