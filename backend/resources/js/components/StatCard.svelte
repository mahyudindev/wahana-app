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
        tone?: 'default' | 'revenue' | 'liability' | 'warning';
        icon?: Snippet;
    } = $props();

    const toneAccent = $derived.by(() => {
        switch (tone) {
            case 'revenue':
                return 'text-teal-700 dark:text-teal-300';
            case 'liability':
                return 'text-blue-700 dark:text-blue-300';
            case 'warning':
                return 'text-amber-700 dark:text-amber-300';
            default:
                return 'text-foreground';
        }
    });
</script>

<Card.Root class="border-border bg-card shadow-xs">
    <Card.Content class="p-4 sm:p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 flex-1 space-y-1">
                <p class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                    {label}
                </p>
                <p class="font-money text-xl font-bold tracking-tight sm:text-2xl {toneAccent}">
                    {value}
                </p>
                {#if hint}
                    <p class="text-xs leading-relaxed text-muted-foreground">{hint}</p>
                {/if}
            </div>
            {#if icon}
                <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted text-foreground" aria-hidden="true">
                    {@render icon()}
                </div>
            {/if}
        </div>
    </Card.Content>
</Card.Root>
