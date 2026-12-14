<script lang="ts">
    import { page } from "@inertiajs/svelte";
    import UserIcon from "@lucide/svelte/icons/user";
    import { Button } from "@/components/ui/button";
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuTrigger,
    } from "@/components/ui/dropdown-menu";
    import UserMenuContent from "@/components/UserMenuContent.svelte";

    let { showSettings = true }: { showSettings?: boolean } = $props();

    const user = $derived(page.props.auth.user);
</script>

{#if user}
    <DropdownMenu>
        <DropdownMenuTrigger>
            {#snippet child({ props })}
                <Button
                    {...props}
                    variant="ghost"
                    size="icon"
                    class="size-10 rounded-full bg-slate-100 text-slate-700 hover:bg-slate-200/70 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700 transition cursor-pointer"
                    aria-label={user.name}
                    title={user.name}
                    data-test="user-menu-button"
                >
                    <UserIcon class="" />
                </Button>
            {/snippet}
        </DropdownMenuTrigger>
        <DropdownMenuContent
            align="end"
            sideOffset={8}
            class="w-56 rounded-2xl p-0 py-1.5 shadow-xl"
        >
            <UserMenuContent {user} {showSettings} />
        </DropdownMenuContent>
    </DropdownMenu>
{/if}
