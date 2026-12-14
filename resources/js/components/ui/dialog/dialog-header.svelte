<script lang="ts">
    import { cn, type WithElementRef } from "@/lib/utils.js";
    import type { HTMLAttributes } from "svelte/elements";

    let {
        ref = $bindable(null),
        class: className,
        children,
        ...restProps
    }: WithElementRef<HTMLAttributes<HTMLDivElement>> = $props();
</script>

<div
    bind:this={ref}
    data-slot="dialog-header"
    class={cn(
        "bg-muted/50 -mx-4 -mt-4 rounded-t-2xl border-b p-4 pr-12 gap-2 flex flex-col",
        className,
    )}
    {...restProps}
>
    {@render children?.()}
</div>
