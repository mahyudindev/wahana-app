<script lang="ts">
    import * as Card from '@/components/ui/card';
    import type { Snippet } from 'svelte';

    let {
        label,
        value,
        hint = '',
        tone = 'default',
        icon,
    }: {
        label: string;
        value: string;
        hint?: string;
        tone?: 'default' | 'revenue' | 'liability' | 'warning' | 'danger';
        icon?: Snippet;
    } = $props();

    const toneAccent = $derived.by(() => {
        switch (tone) {
            case 'revenue':
                return 'text-emerald-700';
            case 'liability':
                return 'text-sky-700';
            case 'warning':
                return 'text-amber-700';
            case 'danger':
                return 'text-destructive';
            default:
                return 'text-foreground';
        }
    });
</script>

<Card.Root class="border border-sidebar-border/70 bg-card shadow-xs ring-0">
    <Card.Content class="p-4 sm:p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 flex-1 space-y-1.5">
                <p class="text-xs font-medium text-muted-foreground">
                    {label}
                </p>
                <p class="font-money text-2xl font-semibold tracking-tight sm:text-3xl {toneAccent}">
                    {value}
                </p>
                {#if hint}
                    <p class="font-money truncate text-xs text-muted-foreground">{hint}</p>
                {/if}
            </div>
            {#if icon}
                <div class="flex size-9 shrink-0 items-center justify-center rounded-md border border-border bg-muted/50 text-foreground" aria-hidden="true">
                    {@render icon()}
                </div>
            {/if}
        </div>
    </Card.Content>
</Card.Root>
