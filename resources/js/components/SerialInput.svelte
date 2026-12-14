<script lang="ts">
    import ScanButton from "@/components/ScanButton.svelte";
    import { Input } from "@/components/ui/input";
    import { isValidSerial } from "@/lib/kodeScan";
    import { cn } from "@/lib/utils";
    import type { HTMLInputAttributes } from "svelte/elements";

    let {
        value = "",
        id,
        name,
        placeholder,
        maxlength,
        required = false,
        autocomplete,
        class: className,
    }: {
        value?: string | null;
        id?: string;
        name?: string;
        placeholder?: string;
        maxlength?: number;
        required?: boolean;
        autocomplete?: HTMLInputAttributes["autocomplete"];
        class?: string;
    } = $props();

    // Seeded once; the parent remounts this with {#key} when the row changes.
    let serial = $state(value ?? "");
    let input = $state<HTMLInputElement | null>(null);

    function onScan(scanned: string) {
        serial = maxlength ? scanned.slice(0, maxlength) : scanned;
        input?.focus();
    }

    // A USB/Bluetooth scanner types the serial then Enter: don't submit the form.
    function blockEnter(event: KeyboardEvent) {
        if (event.key === "Enter") {
            event.preventDefault();
        }
    }
</script>

<div class="relative">
    <Input
        bind:ref={input}
        bind:value={serial}
        {id}
        {name}
        {placeholder}
        {maxlength}
        {required}
        {autocomplete}
        class={cn("pr-11 font-mono", className)}
        onkeydown={blockEnter}
    />
    <div class="absolute inset-y-0 right-1.5 flex items-center">
        <ScanButton
            onscan={onScan}
            label="Pindai QR serial number"
            title="Pindai QR Serial Number"
            validate={isValidSerial}
            rejectedText="QR terdeteksi, tetapi bukan serial number yang valid."
            class="size-7 rounded-lg border-transparent bg-transparent text-muted-foreground shadow-none active:not-aria-[haspopup]:translate-y-0 dark:border-transparent dark:bg-transparent"
        />
    </div>
</div>
