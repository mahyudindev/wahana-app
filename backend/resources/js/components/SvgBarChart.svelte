<script lang="ts">
    import * as Tooltip from '@/components/ui/tooltip';
    import { formatCompactIdr, formatIdr } from '$lib/format';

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
        return Math.max(0, ...vals);
    });

    const scaleMax = $derived(maxVal > 0 ? maxVal : 4);
    const yTicks = $derived([scaleMax, scaleMax * 0.75, scaleMax * 0.5, scaleMax * 0.25, 0]);
    const totalPrimary = $derived(items.reduce((acc, i) => acc + i.primary, 0));

    const labelStep = $derived(items.length > 12 ? Math.ceil(items.length / 8) : items.length > 8 ? 2 : 1);
</script>

<div class="space-y-4">
    <Tooltip.Provider delayDuration={0}>
        <div class="flex gap-3" role="img" aria-label={title}>
            <!-- Y-axis ticks -->
            <div class="font-money flex h-[200px] shrink-0 flex-col justify-between pb-6 text-right text-[11px] text-muted-foreground">
                {#each yTicks as tick}
                    <span>{maxVal > 0 ? formatCompactIdr(Math.round(tick)) : Math.round(tick)}</span>
                {/each}
            </div>

            <!-- Dashed grid & bars -->
            <div class="relative min-w-0 flex-1">
                <div class="relative flex h-44 flex-col justify-between">
                    {#each yTicks as _}
                        <div class="w-full border-t border-dashed border-border"></div>
                    {/each}

                    {#if items.length === 0}
                        <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                            <p class="rounded-md bg-background/90 px-3 py-1.5 text-xs text-muted-foreground">
                                Belum ada data transaksi pada periode ini
                            </p>
                        </div>
                    {:else}
                        <div class="absolute inset-0 flex items-end gap-1.5 px-1 sm:gap-2.5">
                            {#each items as slot}
                                {@const pHeight = slot.primary > 0 ? Math.max(4, Math.round((slot.primary / scaleMax) * 100)) : 0}
                                {@const sHeight = slot.secondary && slot.secondary > 0 ? Math.max(4, Math.round((slot.secondary / scaleMax) * 100)) : 0}
                                <Tooltip.Root>
                                    <Tooltip.Trigger>
                                        {#snippet child({ props })}
                                            <button
                                                type="button"
                                                class="flex h-full min-w-0 flex-1 items-end justify-center gap-0.5 rounded-t-sm px-0.5 transition-colors hover:bg-muted/70 sm:gap-1"
                                                aria-label={`${slot.label}: ${formatIdr(slot.primary)}`}
                                                {...props}
                                            >
                                                <span
                                                    class="w-full max-w-5 rounded-t-sm bg-(--chart-1) transition-all"
                                                    style="height: {pHeight}%"
                                                ></span>
                                                {#if secondaryLabel && slot.secondary !== undefined}
                                                    <span
                                                        class="w-full max-w-5 rounded-t-sm bg-(--chart-2) transition-all"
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
                            {/each}
                        </div>
                    {/if}
                </div>

                <!-- X-axis labels -->
                <div class="font-money mt-2 flex h-4 items-center justify-between gap-1 px-1 text-[11px] text-muted-foreground">
                    {#if items.length === 0}
                        <span>-</span>
                        <span>WIB</span>
                    {:else}
                        {#each items as slot, idx}
                            <span class="flex-1 truncate text-center">
                                {idx % labelStep === 0 || idx === items.length - 1 ? slot.label.slice(5) : ''}
                            </span>
                        {/each}
                    {/if}
                </div>
            </div>
        </div>
    </Tooltip.Provider>

    <!-- Bottom legend matching reference -->
    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-xs">
        <div class="flex flex-wrap items-center gap-4 font-medium text-foreground">
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-block size-2 rounded-full bg-(--chart-1)" aria-hidden="true"></span>
                {primaryLabel}
            </span>
            {#if secondaryLabel}
                <span class="inline-flex items-center gap-1.5">
                    <span class="inline-block size-2 rounded-full bg-(--chart-2)" aria-hidden="true"></span>
                    {secondaryLabel}
                </span>
            {/if}
        </div>
        <span class="font-money text-muted-foreground">
            Total {primaryLabel}: <span class="font-semibold text-foreground">{formatIdr(totalPrimary)}</span>
        </span>
    </div>
</div>
