<script lang="ts">
    import * as Card from '@/components/ui/card';
    import type { Snippet } from 'svelte';

    let {
        label,
        value,
        hint = '',
        tone = 'blue',
        sparkline = [],
        icon,
    }: {
        label: string;
        value: string;
        hint?: string;
        tone?: 'blue' | 'purple' | 'emerald' | 'amber' | 'danger' | 'default' | 'revenue' | 'liability' | 'warning';
        sparkline?: number[];
        icon?: Snippet;
    } = $props();

    const palette = $derived.by(() => {
        switch (tone) {
            case 'purple':
                return { box: 'bg-[#f2e7ff] text-[#7e22ce]', stroke: '#9333ea' };
            case 'emerald':
            case 'revenue':
                return { box: 'bg-[#cffae4] text-[#047857]', stroke: '#059669' };
            case 'amber':
            case 'warning':
                return { box: 'bg-[#fef3c7] text-[#b45309]', stroke: '#d97706' };
            case 'danger':
                return { box: 'bg-[#fee2e2] text-[#dc2626]', stroke: '#dc2626' };
            case 'blue':
            case 'liability':
            default:
                return { box: 'bg-[#dae9fe] text-[#1d69d4]', stroke: '#1d69d4' };
        }
    });

    const sparkPath = $derived.by(() => {
        if (!sparkline || sparkline.length < 2) return '';
        const max = Math.max(1, ...sparkline);
        const min = Math.min(0, ...sparkline);
        const span = Math.max(1, max - min);
        return sparkline
            .map((v, idx) => {
                const x = Math.round((idx / (sparkline.length - 1)) * 68);
                const y = Math.round(22 - ((v - min) / span) * 18);
                return `${idx === 0 ? 'M' : 'L'}${x},${y}`;
            })
            .join(' ');
    });
</script>

<Card.Root class="rounded-xl border border-border bg-card py-0 shadow-[0_1px_2px_rgba(15,23,42,0.05)] ring-0">
    <Card.Content class="flex flex-col justify-between gap-2.5 p-3.5 sm:p-4">
        <div class="flex items-center gap-2.5">
            {#if icon}
                <div
                    class="flex size-8 shrink-0 items-center justify-center rounded-lg {palette.box} [&_svg]:size-3.5"
                    aria-hidden="true"
                >
                    {@render icon()}
                </div>
            {/if}
            <p class="truncate text-xs font-medium text-muted-foreground">{label}</p>
        </div>

        <div class="flex items-end justify-between gap-2">
            <div class="min-w-0 space-y-0.5">
                <p class="font-money truncate text-lg font-bold tracking-tight text-foreground sm:text-xl">
                    {value}
                </p>
                {#if hint}
                    <p class="truncate text-[11px] text-muted-foreground">{hint}</p>
                {/if}
            </div>
            {#if sparkPath}
                <svg
                    viewBox="0 0 68 24"
                    width="56"
                    height="20"
                    class="shrink-0"
                    aria-hidden="true"
                >
                    <path
                        d={sparkPath}
                        fill="none"
                        stroke={palette.stroke}
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                </svg>
            {/if}
        </div>
    </Card.Content>
</Card.Root>
