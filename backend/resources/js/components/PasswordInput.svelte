<script lang="ts">
    import Eye from '@lucide/svelte/icons/eye';
    import EyeOff from '@lucide/svelte/icons/eye-off';
    import { Input } from '@/components/ui/input';
    import { Button } from '@/components/ui/button';
    import { cn } from '$lib/utils.js';

    let {
        value = $bindable(''),
        class: className = '',
        ...rest
    }: {
        value?: string;
        class?: string;
        [key: string]: unknown;
    } = $props();

    let showPassword = $state(false);
</script>

<div class="relative">
    <Input
        type={showPassword ? 'text' : 'password'}
        bind:value
        class={cn('pr-10', className)}
        {...rest}
    />
    <Button
        type="button"
        variant="ghost"
        size="icon"
        onclick={() => (showPassword = !showPassword)}
        class="absolute inset-y-0 right-0 h-full w-10 rounded-l-none text-muted-foreground hover:bg-transparent hover:text-foreground"
        aria-label={showPassword ? 'Sembunyikan password' : 'Tampilkan password'}
        tabindex={-1}
    >
        {#if showPassword}
            <EyeOff class="size-4" aria-hidden="true" />
        {:else}
            <Eye class="size-4" aria-hidden="true" />
        {/if}
    </Button>
</div>
