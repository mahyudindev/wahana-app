<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import { useSidebar } from '@/components/ui/sidebar';
    import { Button } from '@/components/ui/button';
    import { Badge } from '@/components/ui/badge';
    import { Separator } from '@/components/ui/separator';
    import Menu from '@lucide/svelte/icons/menu';
    import PanelLeftClose from '@lucide/svelte/icons/panel-left-close';
    import PanelLeftOpen from '@lucide/svelte/icons/panel-left-open';
    import Sun from '@lucide/svelte/icons/sun';
    import Moon from '@lucide/svelte/icons/moon';

    let {
        title,
        subtitle = '',
        isDark,
        onToggleTheme,
    }: {
        title: string;
        subtitle?: string;
        isDark: boolean;
        onToggleTheme: () => void;
    } = $props();

    const sidebar = useSidebar();
    const user = $derived((page.props as any).auth?.user);
</script>

<header class="sticky top-0 z-30 flex min-h-16 w-full items-center justify-between gap-3 border-b border-border bg-card/95 px-4 py-2 backdrop-blur-xs sm:px-6">
    <div class="flex min-w-0 items-center gap-3">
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
                variant="outline"
                size="icon"
                class="min-h-[44px] min-w-[44px]"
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

        <Separator orientation="vertical" class="hidden h-5 sm:block" />

        <div class="min-w-0">
            <h1 class="truncate text-lg font-bold tracking-tight text-foreground sm:text-xl">{title}</h1>
            {#if subtitle}
                <p class="hidden truncate text-xs text-muted-foreground sm:block">{subtitle}</p>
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
            type="button"
            variant="outline"
            class="min-h-[44px] min-w-[44px] gap-2 px-3"
            onclick={onToggleTheme}
            aria-label={isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'}
        >
            {#if isDark}
                <Sun class="size-4" aria-hidden="true" />
                <span class="hidden text-xs md:inline">Terang</span>
            {:else}
                <Moon class="size-4" aria-hidden="true" />
                <span class="hidden text-xs md:inline">Gelap</span>
            {/if}
        </Button>
    </div>
</header>
