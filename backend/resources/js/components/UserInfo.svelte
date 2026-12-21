<script lang="ts">
    import * as Avatar from '@/components/ui/avatar';
    import { getInitials } from '$lib/initials';

    let {
        user,
        showEmail = false,
        inverted = false,
    }: {
        user: { name?: string; email?: string; role_label?: string } | null | undefined;
        showEmail?: boolean;
        inverted?: boolean;
    } = $props();
</script>

<Avatar.Root class="h-8 w-8 shrink-0 overflow-hidden rounded-full">
    <Avatar.Fallback
        class={inverted
            ? 'rounded-full bg-white text-xs font-bold text-[#12417c]'
            : 'rounded-full bg-muted text-xs font-semibold text-foreground'}
    >
        {getInitials(user?.name)}
    </Avatar.Fallback>
</Avatar.Root>

<div class="grid flex-1 text-left text-sm leading-tight">
    <span class={inverted ? 'truncate font-medium text-white' : 'truncate font-medium text-foreground'}>
        {user?.name ?? 'Staf'}
    </span>
    {#if showEmail && user?.email}
        <span class={inverted ? 'truncate text-xs text-[#b8d0ec]' : 'truncate text-xs text-muted-foreground'}>
            {user.email}
        </span>
    {:else if user?.role_label}
        <span class={inverted ? 'truncate text-xs text-[#b8d0ec]' : 'truncate text-xs text-muted-foreground'}>
            {user.role_label}
        </span>
    {/if}
</div>
