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

<Card.Root class="border-dashed bg-muted/20 shadow-none">
    <Card.Content class="flex flex-col items-center justify-center px-6 py-10 text-center">
        <p class="text-base font-semibold text-foreground">{title}</p>
        <p class="mt-1 max-w-md text-sm text-muted-foreground">{description}</p>
        {#if action}
            <div class="mt-4">
                {@render action()}
            </div>
        {/if}
    </Card.Content>
</Card.Root>
