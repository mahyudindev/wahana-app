<script lang="ts">
    import * as Tooltip from '@/components/ui/tooltip';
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
        minSlots = 14,
    }: {
        title: string;
        primaryLabel: string;
        secondaryLabel?: string;
        items: SeriesItem[];
        minSlots?: number;
    } = $props();

    const maxVal = $derived.by(() => {
        const vals = items.flatMap((i) => [i.primary, i.secondary ?? 0]);
        return Math.max(1, ...vals);
    });

    const peakVal = $derived.by(() => {
        const vals = items.map((i) => i.primary);
        return vals.length ? Math.max(...vals) : 0;
    });

    const paddedSlots = $derived.by(() => {
        const count = Math.max(items.length, minSlots);
        const padCount = Math.max(0, count - items.length);
        const placeholders: Array<SeriesItem | null> = Array.from({ length: padCount }, () => null);
        return [...placeholders, ...items];
    });

    const startAxisLabel = $derived(items[0]?.label ?? '-');
    const midAxisLabel = $derived(items.length > 2 ? items[Math.floor(items.length / 2)].label : '');
    const endAxisLabel = $derived(items[items.length - 1]?.label ?? '-');
</script>

<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="flex flex-wrap items-center gap-4 font-medium text-muted-foreground">
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-block size-2.5 rounded-xs bg-violet-600 dark:bg-violet-500" aria-hidden="true"></span>
                {primaryLabel}
            </span>
            {#if secondaryLabel}
                <span class="inline-flex items-center gap-1.5">
                    <span class="inline-block size-2.5 rounded-xs bg-emerald-600 dark:bg-emerald-500" aria-hidden="true"></span>
                    {secondaryLabel}
                </span>
            {/if}
        </div>
        <span class="font-money text-muted-foreground">
            Peak: <span class="font-semibold text-foreground">{formatIdr(peakVal)}</span>
        </span>
    </div>

    {#if items.length === 0}
        <div class="rounded-lg border border-border bg-muted/20 p-4">
            <div class="flex h-44 items-end gap-1.5">
                {#each Array.from({ length: minSlots }) as _}
                    <div class="h-full flex-1 rounded-xs bg-muted/70 dark:bg-zinc-900"></div>
                {/each}
            </div>
            <p class="mt-3 text-center text-xs text-muted-foreground">
                Belum ada data transaksi pada periode ini untuk {title}.
            </p>
        </div>
    {:else}
        <Tooltip.Provider delayDuration={0}>
            <div class="rounded-lg border border-border bg-muted/15 p-3 sm:p-4" role="img" aria-label={title}>
                <div class="flex h-48 items-end gap-1 sm:gap-1.5">
                    {#each paddedSlots as slot}
                        {#if slot === null}
                            <div class="h-full flex-1 rounded-xs bg-muted/60 dark:bg-zinc-900/90"></div>
                        {:else}
                            {@const pHeight = slot.primary > 0 ? Math.max(4, Math.round((slot.primary / maxVal) * 100)) : 0}
                            {@const sHeight = slot.secondary && slot.secondary > 0 ? Math.max(4, Math.round((slot.secondary / maxVal) * 100)) : 0}
                            <Tooltip.Root>
                                <Tooltip.Trigger>
                                    {#snippet child({ props })}
                                        <button
                                            type="button"
                                            class="group flex h-full flex-1 items-end gap-0.5 rounded-xs bg-muted/60 p-0.5 transition-colors hover:bg-muted dark:bg-zinc-900/90 dark:hover:bg-zinc-800/90"
                                            aria-label={`${slot.label}: ${formatIdr(slot.primary)}`}
                                            {...props}
                                        >
                                            <span
                                                class="w-full rounded-xs bg-violet-600 transition-all dark:bg-violet-500"
                                                style="height: {pHeight}%"
                                            ></span>
                                            {#if secondaryLabel && slot.secondary !== undefined}
                                                <span
                                                    class="w-full rounded-xs bg-emerald-600 transition-all dark:bg-emerald-500"
                                                    style="height: {sHeight}%"
                                                ></span>
                                            {/if}
                                        </button>
                                    {/snippet}
                                </Tooltip.Trigger>
                                <Tooltip.Content side="top" class="font-money text-xs">
                                    <p class="font-sans font-semibold">{slot.label}</p>
                                    <p>{primaryLabel}: {formatIdr(slot.primary)}</p>
                                    {#if secondaryLabel && slot.secondary !== undefined}
                                        <p>{secondaryLabel}: {formatIdr(slot.secondary)}</p>
                                    {/if}
                                </Tooltip.Content>
                            </Tooltip.Root>
                        {/if}
                    {/each}
                </div>
                <div class="font-money mt-2 flex items-center justify-between text-[11px] text-muted-foreground">
                    <span>{startAxisLabel}</span>
                    {#if midAxisLabel}
                        <span>{midAxisLabel}</span>
                    {/if}
                    <span>{endAxisLabel}</span>
                </div>
            </div>
        </Tooltip.Provider>
    {/if}
</div>
