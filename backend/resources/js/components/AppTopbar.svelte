<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import { useSidebar } from '@/components/ui/sidebar';
    import { Button } from '@/components/ui/button';
    import { Badge } from '@/components/ui/badge';
    import { Separator } from '@/components/ui/separator';
    import Menu from '@lucide/svelte/icons/menu';
    import PanelLeftClose from '@lucide/svelte/icons/panel-left-close';
    import PanelLeftOpen from '@lucide/svelte/icons/panel-left-open';

    let {
        title,
    }: {
        title: string;
    } = $props();

    const sidebar = useSidebar();
    const user = $derived((page.props as any).auth?.user);
</script>

<header class="sticky top-0 z-30 flex h-14 w-full items-center justify-between gap-3 border-b border-border bg-background/95 px-4 backdrop-blur-xs sm:px-6">
    <div class="flex min-w-0 items-center gap-2.5">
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
                class="min-h-[44px] min-w-[44px] text-muted-foreground hover:text-foreground"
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

        <Separator orientation="vertical" class="h-4" />

        <span class="truncate text-sm font-medium text-foreground">{title}</span>
    </div>

    <div class="flex shrink-0 items-center gap-2">
        {#if user}
            <Badge variant="outline" class="font-normal text-muted-foreground">
                {user.role_label}
            </Badge>
        {/if}
    </div>
</header>
