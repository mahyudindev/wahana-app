<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import { useSidebar } from '@/components/ui/sidebar';
    import { Button } from '@/components/ui/button';
    import { Badge } from '@/components/ui/badge';
    import Breadcrumbs, { type BreadcrumbItem } from '@/components/Breadcrumbs.svelte';
    import Menu from '@lucide/svelte/icons/menu';
    import PanelLeftClose from '@lucide/svelte/icons/panel-left-close';
    import PanelLeftOpen from '@lucide/svelte/icons/panel-left-open';

    let {
        breadcrumbs = [],
    }: {
        breadcrumbs?: BreadcrumbItem[];
    } = $props();

    const sidebar = useSidebar();
    const user = $derived((page.props as any).auth?.user);
</script>

<header class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-sidebar-border/70 px-4 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 sm:px-6 lg:px-4">
    <div class="flex min-w-0 items-center gap-2">
        {#if sidebar.isMobile}
            <Button
                type="button"
                variant="outline"
                class="min-h-[44px] gap-2 px-3"
                aria-label="Buka menu navigasi"
                aria-expanded={sidebar.openMobile}
                onclick={() => sidebar.toggle()}
            >
                <Menu class="size-4" aria-hidden="true" />
                <span class="text-sm font-medium">Menu</span>
            </Button>
        {:else}
            <Button
                type="button"
                variant="ghost"
                size="icon"
                class="-ml-1 size-7 text-foreground hover:bg-accent"
                aria-label={sidebar.open ? 'Ciutkan sidebar' : 'Perluas sidebar'}
                aria-expanded={sidebar.open}
                onclick={() => sidebar.toggle()}
            >
                {#if sidebar.open}
                    <PanelLeftClose class="size-4" aria-hidden="true" />
                {:else}
                    <PanelLeftOpen class="size-4" aria-hidden="true" />
                {/if}
            </Button>
        {/if}

        {#if breadcrumbs.length > 0}
            <Breadcrumbs {breadcrumbs} />
        {/if}
    </div>

    {#if user}
        <Badge variant="secondary" class="shrink-0 font-normal">
            {user.role_label}
        </Badge>
    {/if}
</header>
