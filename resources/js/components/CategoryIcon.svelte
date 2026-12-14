<script lang="ts">
    import { resolveCategoryIcon } from "@/lib/categoryIcons";
    import { cn } from "@/lib/utils";

    let {
        icon = null,
        tipe,
        class: className = "",
    }: {
        icon?: string | null;
        tipe: string;
        class?: string;
    } = $props();

    const def = $derived(resolveCategoryIcon(icon, tipe));
    const Icon = $derived(def.icon);
</script>

<div
    class={cn(
        "hidden size-9 shrink-0 items-center justify-center rounded-xl bg-muted md:flex",
        className,
    )}
>
    <Icon class={cn("size-4", def.color)} />
</div>
