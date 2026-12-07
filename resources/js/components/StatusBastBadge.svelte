<script lang="ts">
    import { cn } from "@/lib/utils";

    let {
        status,
        label,
        class: className = "",
    }: {
        /** Enum value: draft | terunggah | selesai | kadaluarsa. */
        status: string;
        label: string;
        class?: string;
    } = $props();

    const STYLES: Record<string, string> = {
        draft: "border-slate-300 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300",
        terunggah:
            "border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-800/70 dark:bg-sky-950/60 dark:text-sky-300",
        selesai:
            "border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800/70 dark:bg-emerald-950/60 dark:text-emerald-300",
        kadaluarsa:
            "border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800/70 dark:bg-amber-950/60 dark:text-amber-300",
    };
</script>

<span
    class={cn(
        "inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap",
        STYLES[status] ?? "border-border bg-muted text-muted-foreground",
        className,
    )}
>
    {label}
</span>
