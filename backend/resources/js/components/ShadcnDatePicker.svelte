<script lang="ts">
    import { DateFormatter, getLocalTimeZone, parseDate, type DateValue } from '@internationalized/date';
    import CalendarIcon from '@lucide/svelte/icons/calendar';
    import * as Popover from '@/components/ui/popover';
    import { Calendar } from '@/components/ui/calendar';
    import { Button } from '@/components/ui/button';
    import { cn } from '$lib/utils.js';

    let {
        id,
        value = $bindable(''),
        placeholder = 'Pilih tanggal',
        clearable = false,
        disabled = false,
        class: className = '',
        onValueChange,
    }: {
        id?: string;
        value?: string;
        placeholder?: string;
        clearable?: boolean;
        disabled?: boolean;
        class?: string;
        onValueChange?: (next: string) => void;
    } = $props();

    let open = $state(false);
    const formatter = new DateFormatter('id-ID', { dateStyle: 'medium' });

    function safeParse(raw: string): DateValue | undefined {
        if (!raw || !/^\d{4}-\d{2}-\d{2}$/.test(raw)) return undefined;
        try {
            return parseDate(raw);
        } catch {
            return undefined;
        }
    }

    let selectedDate = $derived(safeParse(value));

    const displayLabel = $derived.by(() => {
        if (!selectedDate) return placeholder;
        return formatter.format(selectedDate.toDate(getLocalTimeZone()));
    });

    function handleSelect(next: DateValue | undefined): void {
        const iso = next ? next.toString() : '';
        value = iso;
        open = false;
        onValueChange?.(iso);
    }

    function clearDate(): void {
        value = '';
        open = false;
        onValueChange?.('');
    }
</script>

<Popover.Root bind:open>
    <Popover.Trigger {id}>
        {#snippet child({ props })}
            <Button
                type="button"
                variant="outline"
                {disabled}
                class={cn(
                    'h-8 w-full justify-start bg-background text-left text-[13px] font-normal',
                    !value && 'text-muted-foreground',
                    className
                )}
                {...props}
                id={id ?? (props.id as string | undefined)}
            >
                <CalendarIcon class="mr-2 size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                <span class="truncate">{displayLabel}</span>
            </Button>
        {/snippet}
    </Popover.Trigger>
    <Popover.Content class="w-auto p-0" align="start">
        <Calendar
            type="single"
            value={selectedDate}
            onValueChange={handleSelect}
            captionLayout="dropdown"
            locale="id-ID"
        />
        {#if clearable && value}
            <div class="border-t border-border p-2 flex justify-end">
                <Button type="button" variant="ghost" size="sm" onclick={clearDate}>
                    Hapus Tanggal
                </Button>
            </div>
        {/if}
    </Popover.Content>
</Popover.Root>
