<script lang="ts">
    import { cn } from "@/lib/utils";

    let {
        tipe,
        class: className = "",
    }: {
        tipe: string;
        class?: string;
    } = $props();

    const META: Record<string, { label: string; style: string }> = {
        masuk: {
            label: "Stok Masuk",
            style: "border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800/70 dark:bg-emerald-950/60 dark:text-emerald-300",
        },
        keluar: {
            label: "Stok Keluar",
            style: "border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800/70 dark:bg-amber-950/60 dark:text-amber-300",
        },
        koreksi: {
            label: "Koreksi",
            style: "border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-800/70 dark:bg-sky-950/60 dark:text-sky-300",
        },
    };

    const meta = $derived(META[tipe]);
</script>

<span
    class={cn(
        "inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap",
        meta?.style ?? "border-border bg-muted text-muted-foreground",
        className,
    )}
>
    {meta?.label ?? tipe}
</span>
