<script lang="ts">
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

<div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-border bg-card/60 px-6 py-10 text-center">
    <p class="text-base font-semibold text-foreground">{title}</p>
    <p class="mt-1 max-w-md text-sm text-muted-foreground">{description}</p>
    {#if action}
        <div class="mt-4">
            {@render action()}
        </div>
    {/if}
</div>
