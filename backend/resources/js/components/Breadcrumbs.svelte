<script lang="ts">
    import * as Breadcrumb from '@/components/ui/breadcrumb';

    export type BreadcrumbItem = {
        title: string;
        href?: string;
    };

    let {
        breadcrumbs = [],
    }: {
        breadcrumbs: BreadcrumbItem[];
    } = $props();
</script>

<Breadcrumb.Root>
    <Breadcrumb.List>
        {#each breadcrumbs as item, index (`${item.title}-${index}`)}
            <Breadcrumb.Item>
                {#if index === breadcrumbs.length - 1 || !item.href}
                    <Breadcrumb.Page>{item.title}</Breadcrumb.Page>
                {:else}
                    <Breadcrumb.Link href={item.href}>{item.title}</Breadcrumb.Link>
                {/if}
            </Breadcrumb.Item>
            {#if index !== breadcrumbs.length - 1}
                <Breadcrumb.Separator />
            {/if}
        {/each}
    </Breadcrumb.List>
</Breadcrumb.Root>
