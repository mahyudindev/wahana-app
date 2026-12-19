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
                return 'text-emerald-600 dark:text-emerald-400';
            case 'liability':
                return 'text-sky-600 dark:text-sky-400';
            case 'warning':
                return 'text-amber-600 dark:text-amber-400';
            case 'danger':
                return 'text-rose-600 dark:text-rose-400';
            default:
                return 'text-foreground';
        }
    });
</script>

<Card.Root class="border-border bg-card shadow-none">
    <Card.Content class="p-4 sm:p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 flex-1 space-y-1.5">
                <p class="text-xs font-medium text-muted-foreground">
                    {label}
                </p>
                <p class="font-money text-2xl font-bold tracking-tight sm:text-3xl {toneAccent}">
                    {value}
                </p>
                {#if hint}
                    <p class="font-money truncate text-xs text-muted-foreground">{hint}</p>
                {/if}
            </div>
            {#if icon}
                <div class="flex size-9 shrink-0 items-center justify-center rounded-md border border-border bg-muted/50" aria-hidden="true">
                    {@render icon()}
                </div>
            {/if}
        </div>
    </Card.Content>
</Card.Root>
