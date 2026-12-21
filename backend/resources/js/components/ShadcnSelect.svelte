<script lang="ts">
    import * as Select from '@/components/ui/select';
    import { cn } from '$lib/utils.js';

    export type SelectOption = {
        value: string;
        label: string;
    };

    const EMPTY_SENTINEL = '__empty__';

    let {
        id,
        value = $bindable(''),
        options,
        placeholder = 'Pilih opsi...',
        disabled = false,
        required = false,
        name,
        class: className = '',
        onValueChange,
    }: {
        id?: string;
        value?: string;
        options: SelectOption[];
        placeholder?: string;
        disabled?: boolean;
        required?: boolean;
        name?: string;
        class?: string;
        onValueChange?: (next: string) => void;
    } = $props();

    function toInternal(val: string): string {
        return val === '' ? EMPTY_SENTINEL : val;
    }

    function fromInternal(val: string): string {
        return val === EMPTY_SENTINEL ? '' : val;
    }

    let internalValue = $derived(toInternal(value));
    const selectedLabel = $derived(
        options.find((opt) => opt.value === value)?.label ?? placeholder
    );

    function handleValueChange(nextInternal: string): void {
        const next = fromInternal(nextInternal);
        value = next;
        onValueChange?.(next);
    }
</script>

<Select.Root
    type="single"
    value={internalValue}
    onValueChange={handleValueChange}
    {disabled}
    {required}
    {name}
>
    <Select.Trigger
        {id}
        class={cn('h-8 w-full bg-background text-left text-[13px]', className)}
    >
        <span class="truncate">{selectedLabel}</span>
    </Select.Trigger>
    <Select.Content>
        {#each options as opt (toInternal(opt.value))}
            <Select.Item value={toInternal(opt.value)} label={opt.label}>
                {opt.label}
            </Select.Item>
        {/each}
    </Select.Content>
</Select.Root>
