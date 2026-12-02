<script lang="ts">
    import Boxes from "@lucide/svelte/icons/boxes";
    import type { Snippet } from "svelte";
    import ThemeToggle from "@/components/ThemeToggle.svelte";
    import UserMenu from "@/components/UserMenu.svelte";

    let { children }: { children?: Snippet } = $props();
</script>

<div class="min-h-svh bg-background">
    <header class="sticky top-0 z-10 border-b bg-card/80 backdrop-blur">
        <div
            class="mx-auto flex h-14 max-w-3xl items-center justify-between gap-3 px-4"
        >
            <div class="flex items-center gap-2.5">
                <div
                    class="flex size-9 items-center justify-center rounded-xl bg-primary text-primary-foreground"
                >
                    <Boxes class="size-5" />
                </div>
                <div class="leading-tight">
                    <p class="text-sm font-semibold tracking-wide">MAS SURYO</p>
                    <p class="text-xs text-muted-foreground">
                        Kominfo Ponorogo
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <ThemeToggle />
                <UserMenu showSettings={false} />
            </div>
        </div>
    </header>

    <main class="mx-auto w-full max-w-3xl p-4">
        {@render children?.()}
    </main>
</div>
