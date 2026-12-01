<script lang="ts">
    import ScanButton from "@/components/ScanButton.svelte";
    import { Input } from "@/components/ui/input";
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
    let kode = $state(value ?? "");
    let input = $state<HTMLInputElement | null>(null);

    function onScan(scanned: string) {
        kode = scanned;
        input?.focus();
    }

    // A USB/Bluetooth scanner types the kode then Enter: don't submit the form.
    function blockEnter(event: KeyboardEvent) {
        if (event.key === "Enter") {
            event.preventDefault();
        }
    }
</script>

<div class="flex gap-2">
    <Input
        bind:ref={input}
        bind:value={kode}
        {id}
        {name}
        {placeholder}
        {maxlength}
        {required}
        {autocomplete}
        class={cn("font-mono", className)}
        onkeydown={blockEnter}
    />
    <ScanButton
        onscan={onScan}
        label="Pindai QR kode"
        class="size-10 rounded-xl"
    />
</div>
