<script lang="ts">
    import { cn } from "@/lib/utils";

    let {
        nama,
        class: className = "",
    }: {
        nama: string;
        class?: string;
    } = $props();

    const STYLES: Record<string, string> = {
        Baik: "border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800/70 dark:bg-emerald-950/60 dark:text-emerald-300",
        Rusak: "border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800/70 dark:bg-amber-950/60 dark:text-amber-300",
        "Rusak Total":
            "border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800/70 dark:bg-rose-950/60 dark:text-rose-300",
        Hilang: "border-slate-300 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300",
    };
</script>

<span
    class={cn(
        "inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap",
        STYLES[nama] ?? "border-border bg-muted text-muted-foreground",
        className,
    )}
>
    {nama}
</span>
