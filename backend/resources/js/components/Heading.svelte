<script lang="ts">
    let {
        title,
        description = '',
        variant = 'default',
    }: {
        title: string;
        description?: string;
        variant?: 'default' | 'small';
    } = $props();
</script>

<div class="min-w-0 space-y-0.5">
    {#if variant === 'small'}
        <h2 class="text-base font-medium text-foreground">{title}</h2>
    {:else}
        <h1 class="text-xl font-semibold tracking-tight text-foreground">{title}</h1>
    {/if}
    {#if description}
        <p class="text-sm text-muted-foreground">{description}</p>
    {/if}
</div>
