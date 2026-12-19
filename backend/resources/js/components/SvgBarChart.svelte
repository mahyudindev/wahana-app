<script lang="ts">
    import { formatIdr } from '$lib/format';

    type SeriesItem = {
        label: string;
        primary: number;
        secondary?: number;
    };

    let {
        title,
        primaryLabel,
        secondaryLabel = '',
        items,
    }: {
        title: string;
        primaryLabel: string;
        secondaryLabel?: string;
        items: SeriesItem[];
    } = $props();

    const maxVal = $derived.by(() => {
        const vals = items.flatMap((i) => [i.primary, i.secondary ?? 0]);
        return Math.max(1, ...vals);
    });
</script>

<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="text-sm font-semibold text-foreground">{title}</h3>
        <div class="flex flex-wrap items-center gap-4 text-xs font-medium text-muted-foreground">
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-block size-3 rounded-xs bg-teal-700 dark:bg-teal-400" aria-hidden="true"></span>
                {primaryLabel}
            </span>
            {#if secondaryLabel}
                <span class="inline-flex items-center gap-1.5">
                    <span class="inline-block size-3 rounded-xs bg-blue-700 dark:bg-blue-400" aria-hidden="true"></span>
                    {secondaryLabel}
                </span>
            {/if}
        </div>
    </div>

    {#if items.length === 0}
        <p class="rounded-lg border border-dashed border-border p-6 text-center text-sm text-muted-foreground">
            Belum ada data grafik untuk periode yang dipilih.
        </p>
    {:else}
        <div class="space-y-3" role="img" aria-label={title}>
            {#each items as item}
                {@const primaryPct = Math.max(2, Math.round((item.primary / maxVal) * 100))}
                {@const secondaryPct = item.secondary !== undefined ? Math.max(2, Math.round((item.secondary / maxVal) * 100)) : 0}
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-baseline justify-between gap-2 text-xs">
                        <span class="font-medium text-foreground">{item.label}</span>
                        <span class="font-money text-muted-foreground">
                            {formatIdr(item.primary)}
                            {#if secondaryLabel && item.secondary !== undefined}
                                / {formatIdr(item.secondary)}
                            {/if}
                        </span>
                    </div>
                    <div class="space-y-1">
                        <div class="h-2.5 w-full overflow-hidden rounded-sm bg-muted">
                            <div
                                class="h-full rounded-sm bg-teal-700 transition-all dark:bg-teal-400"
                                style="width: {primaryPct}%"
                            ></div>
                        </div>
                        {#if secondaryLabel && item.secondary !== undefined}
                            <div class="h-2 w-full overflow-hidden rounded-sm bg-muted">
                                <div
                                    class="h-full rounded-sm bg-blue-700 transition-all dark:bg-blue-400"
                                    style="width: {secondaryPct}%"
                                ></div>
                            </div>
                        {/if}
                    </div>
                </div>
            {/each}
        </div>
    {/if}
</div>
