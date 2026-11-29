<script lang="ts">
    import { Link } from "@inertiajs/svelte";
    import LayoutGrid from "@lucide/svelte/icons/layout-grid";
    import Tags from "@lucide/svelte/icons/tags";
    import type { Snippet } from "svelte";
    import AppLogo from "@/components/AppLogo.svelte";
    import NavMain from "@/components/NavMain.svelte";
    import {
        Sidebar,
        SidebarContent,
        SidebarHeader,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
    } from "@/components/ui/sidebar";
    import { can } from "@/lib/can";
    import { toUrl } from "@/lib/utils";
    import { dashboard } from "@/routes";
    import { index as kategoriIndex } from "@/routes/master/kategori";
    import type { NavItem } from "@/types";

    let {
        children,
    }: {
        children?: Snippet;
    } = $props();

    const mainNavItems: NavItem[] = $derived([
        {
            title: "Dashboard",
            href: dashboard(),
            icon: LayoutGrid,
        },
        ...(can("master.view")
            ? [
                  {
                      title: "Kategori Barang",
                      href: kategoriIndex(),
                      icon: Tags,
                  },
              ]
            : []),
    ]);
</script>

<Sidebar collapsible="icon" variant="inset">
    <SidebarHeader>
        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton size="lg" asChild>
                    {#snippet children(props)}
                        <Link
                            {...props}
                            href={toUrl(dashboard())}
                            class={props.class}
                        >
                            <AppLogo />
                        </Link>
                    {/snippet}
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarHeader>

    <SidebarContent>
        <NavMain items={mainNavItems} />
    </SidebarContent>
</Sidebar>
{@render children?.()}
