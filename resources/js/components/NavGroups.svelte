<script lang="ts">
    import { Link } from "@inertiajs/svelte";
    import ChevronRight from "@lucide/svelte/icons/chevron-right";
    import { cubicOut } from "svelte/easing";
    import { slide } from "svelte/transition";
    import {
        Popover,
        PopoverContent,
        PopoverTrigger,
    } from "@/components/ui/popover";
    import {
        SidebarGroup,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
        useSidebar,
    } from "@/components/ui/sidebar";
    import { can } from "@/lib/can";
    import { currentUrlState } from "@/lib/currentUrl.svelte";
    import { cn, toUrl } from "@/lib/utils";
    import type { NavEntry, NavGroup, NavItem } from "@/types";

    let {
        entries = [],
    }: {
        entries: NavEntry[];
    } = $props();

    const url = currentUrlState();
    const { isMobile, state: sidebarState, setOpenMobile } = useSidebar();

    const isGroup = (entry: NavEntry): entry is NavGroup => "items" in entry;
    const allowed = (item: NavItem) => !item.permission || can(item.permission);
    // Several items can match one URL (e.g. /perangkat-daerah and /perangkat-daerah/pic):
    // only the most specific (longest) match is active.
    const activeHref = $derived.by(() => {
        const items = entries.flatMap((entry) =>
            isGroup(entry) ? entry.items : [entry],
        );
        let best = "";

        for (const item of items) {
            const href = toUrl(item.href);

            if (
                url.isCurrentOrParentUrl(item.href, url.currentUrl) &&
                href.length > best.length
            ) {
                best = href;
            }
        }

        return best;
    });
    const isActive = (item: NavItem) =>
        activeHref !== "" && toUrl(item.href) === activeHref;
    const groupActive = (group: NavGroup) => group.items.some(isActive);

    // Drop items the user may not see, and groups left without items.
    const visible = $derived(
        entries.flatMap((entry): NavEntry[] => {
            if (!isGroup(entry)) {
                return allowed(entry) ? [entry] : [];
            }

            const items = entry.items.filter(allowed);

            return items.length ? [{ ...entry, items }] : [];
        }),
    );

    // Icon-only mode only applies on desktop; the mobile sheet is always full.
    const collapsed = $derived($sidebarState === "collapsed" && !$isMobile);

    // Accordion: only one group is expanded at a time. `undefined` means the
    // user has not toggled anything yet, so the group of the current page is shown.
    let openGroup = $state<string | null | undefined>(undefined);
    let openPopovers = $state<Record<string, boolean>>({});

    const isOpen = (group: NavGroup) =>
        openGroup === undefined
            ? groupActive(group)
            : openGroup === group.title;

    // On navigation: expand the group of the current page (collapsing the others)
    // and close floating popovers.
    $effect(() => {
        void url.currentUrl;

        const active = visible.find(
            (entry) => isGroup(entry) && groupActive(entry),
        );

        if (active) {
            openGroup = active.title;
        }

        openPopovers = {};
    });

    // Close the mobile sheet only when the URL really changes. This component is
    // mounted when the sheet opens, so closing on mount would shut it right away.
    let lastUrl: string | undefined;

    $effect(() => {
        const current = url.currentUrl;

        if (lastUrl !== undefined && lastUrl !== current) {
            setOpenMobile(false);
        }

        lastUrl = current;
    });

    const rowClass =
        "h-auto rounded-xl px-3.5 py-2.5 font-medium text-slate-200 hover:bg-slate-800/80 hover:text-white";
    const activeRowClass =
        "bg-sidebar-primary text-white shadow-md shadow-sidebar-primary/20 hover:bg-sidebar-primary data-[active=true]:bg-sidebar-primary data-[active=true]:text-white";
    const buttonClass = (active: boolean) =>
        cn(rowClass, active && activeRowClass);
</script>

{#snippet leaf(item: NavItem)}
    <SidebarMenuButton
        asChild
        isActive={isActive(item)}
        tooltip={item.title}
        class={buttonClass(isActive(item))}
    >
        {#snippet children(props)}
            <Link {...props} href={toUrl(item.href)} class={props.class}>
                {#if item.icon}
                    <item.icon class="size-4 shrink-0" />
                {/if}
                <span>{item.title}</span>
            </Link>
        {/snippet}
    </SidebarMenuButton>
{/snippet}

<SidebarGroup class="px-2 py-0">
    <div
        class="px-3.5 pt-5 pb-2 text-[11px] font-semibold tracking-wider text-slate-500 uppercase group-data-[collapsible=icon]:hidden"
    >
        Navigasi
    </div>
    <SidebarMenu>
        {#each visible as entry (entry.title)}
            <SidebarMenuItem>
                {#if !isGroup(entry)}
                    {@render leaf(entry)}
                {:else if collapsed}
                    <Popover
                        open={Boolean(openPopovers[entry.title])}
                        onOpenChange={(value) =>
                            (openPopovers[entry.title] = value)}
                    >
                        <PopoverTrigger>
                            {#snippet child({ props })}
                                <SidebarMenuButton
                                    {...props}
                                    isActive={groupActive(entry)}
                                    class={buttonClass(groupActive(entry))}
                                    aria-label={entry.title}
                                >
                                    {#if entry.icon}
                                        <entry.icon class="size-4 shrink-0" />
                                    {/if}
                                </SidebarMenuButton>
                            {/snippet}
                        </PopoverTrigger>
                        <PopoverContent
                            side="right"
                            align="start"
                            sideOffset={12}
                            class="w-56 gap-1 p-2"
                        >
                            <div
                                class="px-3 py-1.5 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                {entry.title}
                            </div>
                            {#each entry.items as item (toUrl(item.href))}
                                <Link
                                    href={toUrl(item.href)}
                                    class={cn(
                                        "block rounded-lg px-3 py-2 text-sm hover:bg-accent",
                                        isActive(item) &&
                                            "bg-sidebar-primary font-medium text-white hover:bg-sidebar-primary",
                                    )}
                                >
                                    {item.title}
                                </Link>
                            {/each}
                        </PopoverContent>
                    </Popover>
                {:else}
                    {@const open = isOpen(entry)}
                    <SidebarMenuButton
                        class={buttonClass(false)}
                        aria-expanded={open}
                        onclick={() => (openGroup = open ? null : entry.title)}
                    >
                        {#if entry.icon}
                            <entry.icon class="size-4 shrink-0" />
                        {/if}
                        <span>{entry.title}</span>
                        <ChevronRight
                            class={cn(
                                "ml-auto size-4 shrink-0 transition-transform duration-200",
                                open && "rotate-90",
                            )}
                        />
                    </SidebarMenuButton>
                    {#if open}
                        <ul
                            transition:slide={{
                                duration: 250,
                                easing: cubicOut,
                            }}
                            class="mt-1 ml-5.5 flex flex-col gap-1 overflow-hidden border-l border-slate-800 pl-3"
                        >
                            {#each entry.items as item (toUrl(item.href))}
                                <li>
                                    <Link
                                        href={toUrl(item.href)}
                                        class={cn(
                                            "block rounded-xl px-3 py-2 text-sm text-slate-300 transition-colors hover:bg-slate-800/80 hover:text-white",
                                            isActive(item) &&
                                                "bg-sidebar-primary font-medium text-white shadow-md shadow-sidebar-primary/20 hover:bg-sidebar-primary",
                                        )}
                                    >
                                        {item.title}
                                    </Link>
                                </li>
                            {/each}
                        </ul>
                    {/if}
                {/if}
            </SidebarMenuItem>
        {/each}
    </SidebarMenu>
</SidebarGroup>
