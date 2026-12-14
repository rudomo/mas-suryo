<script lang="ts">
    import ScanLine from "@lucide/svelte/icons/scan-line";
    import QrScannerDialog from "@/components/QrScannerDialog.svelte";
    import { Button } from "@/components/ui/button";
    import { cn } from "@/lib/utils";

    let {
        onscan,
        label = "Pindai QR",
        title,
        validate,
        rejectedText,
        class: className,
    }: {
        onscan: (kode: string) => void;
        label?: string;
        title?: string;
        validate?: (value: string) => boolean;
        rejectedText?: string;
        class?: string;
    } = $props();

    let open = $state(false);
</script>

<Button
    type="button"
    variant="outline"
    size="icon"
    class={cn("shrink-0", className)}
    aria-label={label}
    title={label}
    onclick={() => (open = true)}
>
    <ScanLine class="size-4" />
</Button>

<QrScannerDialog bind:open {onscan} {title} {validate} {rejectedText} />
