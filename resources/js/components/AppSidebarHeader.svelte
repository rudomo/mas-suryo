<script lang="ts">
    import Breadcrumbs from "@/components/Breadcrumbs.svelte";
    import ScanLookupButton from "@/components/ScanLookupButton.svelte";
    import ThemeToggle from "@/components/ThemeToggle.svelte";
    import UserMenu from "@/components/UserMenu.svelte";
    import { SidebarTrigger } from "@/components/ui/sidebar";
    import { can } from "@/lib/can";
    import type { BreadcrumbItem } from "@/types";

    let {
        breadcrumbs = [],
    }: {
        breadcrumbs?: BreadcrumbItem[];
    } = $props();
</script>

<header
    class="flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/70 px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
>
    <div class="flex items-center gap-2">
        <SidebarTrigger class="-ml-1" />
        {#if breadcrumbs && breadcrumbs.length > 0}
            <Breadcrumbs {breadcrumbs} />
        {/if}
    </div>

    <div class="ml-auto flex items-center gap-2.5">
        {#if can("barang.view") || can("habis_pakai.view")}
            <ScanLookupButton />
        {/if}
        <ThemeToggle />
        <UserMenu />
    </div>
</header>
