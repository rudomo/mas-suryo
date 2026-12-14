<script lang="ts">
    import Moon from "@lucide/svelte/icons/moon";
    import Sun from "@lucide/svelte/icons/sun";
    import { Button } from "@/components/ui/button";
    import { themeState } from "@/lib/theme.svelte";

    let { class: className = "" }: { class?: string } = $props();

    const { resolvedAppearance, updateAppearance } = themeState();

    const isDark = $derived(resolvedAppearance() === "dark");

    function toggle() {
        updateAppearance(isDark ? "light" : "dark");
    }
</script>

<Button
    type="button"
    variant="ghost"
    size="icon"
    class="size-10 rounded-full transition cursor-pointer {className}"
    onclick={toggle}
    aria-label="Ganti tema"
    title="Ganti mode gelap / terang"
    data-test="theme-toggle"
>
    {#if isDark}
        <Sun class="text-amber-400" />
    {:else}
        <Moon />
    {/if}
</Button>
