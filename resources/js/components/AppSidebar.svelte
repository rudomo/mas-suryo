<script lang="ts">
    import { Link } from "@inertiajs/svelte";
    import type { Snippet } from "svelte";
    import AppLogo from "@/components/AppLogo.svelte";
    import NavGroups from "@/components/NavGroups.svelte";
    import {
        Sidebar,
        SidebarContent,
        SidebarHeader,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
    } from "@/components/ui/sidebar";
    import { navigation } from "@/lib/menu";
    import { toUrl } from "@/lib/utils";
    import { dashboard } from "@/routes";

    let {
        children,
    }: {
        children?: Snippet;
    } = $props();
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
        <NavGroups entries={navigation} />
    </SidebarContent>
</Sidebar>
{@render children?.()}
