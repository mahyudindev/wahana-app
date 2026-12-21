<script lang="ts">
    import * as Card from '@/components/ui/card';
    import type { Snippet } from 'svelte';

    let {
        title,
        description,
        action,
    }: {
        title: string;
        description: string;
        action?: Snippet;
    } = $props();
</script>

<Card.Root class="border-dashed bg-muted/20 py-0 shadow-none ring-0">
    <Card.Content class="flex flex-col items-center justify-center px-4 py-6 text-center">
        <p class="text-[13px] font-semibold text-foreground">{title}</p>
        <p class="mt-0.5 max-w-md text-xs text-muted-foreground">{description}</p>
        {#if action}
            <div class="mt-3">
                {@render action()}
            </div>
        {/if}
    </Card.Content>
</Card.Root>
