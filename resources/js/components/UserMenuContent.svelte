<script lang="ts">
    import { Link, router } from "@inertiajs/svelte";
    import LogOut from "@lucide/svelte/icons/log-out";
    import Settings from "@lucide/svelte/icons/settings";
    import {
        DropdownMenuGroup,
        DropdownMenuItem,
        DropdownMenuLabel,
        DropdownMenuSeparator,
    } from "@/components/ui/dropdown-menu";
    import { toUrl } from "@/lib/utils";
    import { logout } from "@/routes";
    import { edit } from "@/routes/profile";
    import type { User } from "@/types";

    let {
        user,
        showSettings = true,
    }: {
        user: User;
        showSettings?: boolean;
    } = $props();

    // Position/jabatan when the user has one, otherwise the email.
    const subtitle = $derived(
        typeof user.jabatan === "string" && user.jabatan !== ""
            ? user.jabatan
            : user.email,
    );

    // bits-ui passes its own onclick (closes the menu); run it, then clear cached data.
    function handleLogout(propsOnClick?: unknown) {
        return (event: MouseEvent) => {
            if (typeof propsOnClick === "function") {
                propsOnClick(event);
            }
            router.flushAll();
        };
    }
</script>

<DropdownMenuLabel class="px-3.5 py-2.5 font-normal">
    <p class="truncate text-sm font-bold text-foreground">{user.name}</p>
    <p class="mt-0.5 truncate text-[11px] text-muted-foreground">
        {subtitle}
    </p>
</DropdownMenuLabel>
<DropdownMenuSeparator />
<DropdownMenuGroup class="p-1.5">
    {#if showSettings}
        <DropdownMenuItem class="rounded-xl px-3 py-2 text-xs font-semibold">
            {#snippet child({ props })}
                <Link {...props} href={toUrl(edit())} prefetch>
                    <Settings />
                    Settings
                </Link>
            {/snippet}
        </DropdownMenuItem>
    {/if}
    <DropdownMenuItem
        variant="destructive"
        class="rounded-xl px-3 py-2 text-xs font-bold"
    >
        {#snippet child({ props })}
            <Link
                {...props}
                href={logout()}
                as="button"
                onclick={() => handleLogout(props.onclick)}
                data-test="logout-button"
            >
                <LogOut />
                Keluar / Logout
            </Link>
        {/snippet}
    </DropdownMenuItem>
</DropdownMenuGroup>
