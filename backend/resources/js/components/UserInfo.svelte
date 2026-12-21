<script lang="ts">
    import * as Avatar from '@/components/ui/avatar';
    import { getInitials } from '$lib/initials';

    let {
        user,
        showEmail = false,
    }: {
        user: { name?: string; email?: string; role_label?: string } | null | undefined;
        showEmail?: boolean;
    } = $props();
</script>

<Avatar.Root class="h-8 w-8 overflow-hidden rounded-lg">
    <Avatar.Fallback class="rounded-lg bg-muted text-xs font-semibold text-foreground">
        {getInitials(user?.name)}
    </Avatar.Fallback>
</Avatar.Root>

<div class="grid flex-1 text-left text-sm leading-tight">
    <span class="truncate font-medium">{user?.name ?? 'Staf'}</span>
    {#if showEmail && user?.email}
        <span class="truncate text-xs text-muted-foreground">{user.email}</span>
    {:else if user?.role_label}
        <span class="truncate text-xs text-muted-foreground">{user.role_label}</span>
    {/if}
</div>
