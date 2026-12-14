<script lang="ts">
    import { cn } from "@/lib/utils";

    let {
        tipe,
        label,
        class: className = "",
    }: {
        /** Enum value: penyerahan | penarikan | kehilangan. */
        tipe: string;
        label: string;
        class?: string;
    } = $props();

    const STYLES: Record<string, string> = {
        penyerahan:
            "border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-800/70 dark:bg-violet-950/60 dark:text-violet-300",
        penarikan:
            "border-orange-200 bg-orange-50 text-orange-700 dark:border-orange-800/70 dark:bg-orange-950/60 dark:text-orange-300",
        kehilangan:
            "border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800/70 dark:bg-rose-950/60 dark:text-rose-300",
    };
</script>

<span
    class={cn(
        "inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap",
        STYLES[tipe] ?? "border-border bg-muted text-muted-foreground",
        className,
    )}
>
    {label}
</span>
