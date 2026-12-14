<script lang="ts">
    import { cn, type WithElementRef } from "@/lib/utils.js";
    import type {
        HTMLInputAttributes,
        HTMLInputTypeAttribute,
    } from "svelte/elements";

    type InputType = Exclude<HTMLInputTypeAttribute, "file">;

    type Props = WithElementRef<
        Omit<HTMLInputAttributes, "type"> &
            (
                | { type: "file"; files?: FileList | null }
                | { type?: InputType; files?: undefined }
            )
    >;

    let {
        ref = $bindable(null),
        value = $bindable(),
        type,
        files = $bindable(),
        class: className,
        "data-slot": dataSlot = "input",
        ...restProps
    }: Props = $props();
</script>

{#if type === "file"}
    <input
        bind:this={ref}
        data-slot={dataSlot}
        class={cn(
            "border-input bg-card dark:bg-muted placeholder:text-muted-foreground focus-visible:border-primary focus-visible:ring-primary/20 aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive dark:aria-invalid:border-destructive/50 disabled:bg-muted disabled:text-muted-foreground file:h-6 file:text-sm file:font-medium file:inline-flex file:border-0 file:bg-transparent file:text-foreground h-10 w-full min-w-0 rounded-xl border px-3.5 py-2 text-base md:text-sm transition-colors outline-none focus-visible:ring-2 aria-invalid:ring-2 disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50",
            className,
        )}
        type="file"
        bind:files
        bind:value
        {...restProps}
    />
{:else}
    <input
        bind:this={ref}
        data-slot={dataSlot}
        class={cn(
            "border-input bg-card dark:bg-muted placeholder:text-sm md:placeholder:text-sm placeholder:text-muted-foreground focus-visible:border-primary focus-visible:ring-primary/20 aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive dark:aria-invalid:border-destructive/50 disabled:bg-muted disabled:text-muted-foreground file:h-6 file:text-sm file:font-medium file:inline-flex file:border-0 file:bg-transparent file:text-foreground h-10 w-full min-w-0 rounded-xl border px-3.5 py-2 text-base md:text-sm transition-colors outline-none focus-visible:ring-2 aria-invalid:ring-2 disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50",
            className,
        )}
        {type}
        bind:value
        {...restProps}
    />
{/if}
