<script lang="ts">
    import { cn } from "@/lib/utils";

    let {
        ditemukan,
        class: className = "",
    }: {
        ditemukan: boolean;
        class?: string;
    } = $props();
</script>

<span
    class={cn(
        "inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap",
        ditemukan
            ? "border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800/70 dark:bg-emerald-950/60 dark:text-emerald-300"
            : "border-slate-300 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300",
        className,
    )}
>
    {ditemukan ? "Ditemukan" : "Hilang"}
</span>
