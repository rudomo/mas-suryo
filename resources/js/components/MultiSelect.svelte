<script lang="ts">
    import Check from "@lucide/svelte/icons/check";
    import ChevronDown from "@lucide/svelte/icons/chevron-down";
    import X from "@lucide/svelte/icons/x";
    import { Input } from "@/components/ui/input";
    import { cn } from "@/lib/utils";

    type Option = {
        value: string;
        label: string;
        hint?: string | null;
        /** Extra text that is searchable but not shown. */
        keywords?: string | null;
        /** Shorter text for the chip under the input; falls back to label. */
        chipLabel?: string | null;
        /** Shown on the chip from the sm breakpoint up (hidden on mobile). */
        chipHint?: string | null;
        /** Shown first on the chip, in muted text (e.g. the kategori); always visible. */
        chipPrefix?: string | null;
    };

    let {
        id,
        name,
        value = $bindable([]),
        options = [],
        placeholder = "Pilih…",
        emptyText = "Tidak ada hasil.",
        hideHintOnMobile = false,
        onchange,
        class: className = "",
        inputClass = "",
    }: {
        id?: string;
        /** Submitted as one hidden input per value, e.g. "barang_ids[]". */
        name?: string;
        value?: string[];
        options?: Option[];
        placeholder?: string;
        emptyText?: string;
        /** Hide the right-hand hint of each list row on small screens. */
        hideHintOnMobile?: boolean;
        onchange?: (value: string[]) => void;
        class?: string;
        inputClass?: string;
    } = $props();

    let open = $state(false);
    let text = $state("");
    let highlighted = $state(0);
    let root = $state<HTMLDivElement>();
    let listEl = $state<HTMLUListElement>();

    const selected = $derived(
        value
            .map((v) => options.find((o) => o.value === v))
            .filter((o): o is Option => o !== undefined),
    );

    const items = $derived.by(() => {
        const needle = text.trim().toLowerCase();

        if (needle === "") {
            return options;
        }

        return options.filter((o) =>
            [o.label, o.hint ?? "", o.keywords ?? ""].some((s) =>
                s.toLowerCase().includes(needle),
            ),
        );
    });

    // Keep the highlighted row visible while moving with the arrow keys.
    $effect(() => {
        if (open) {
            listEl?.children[highlighted]?.scrollIntoView({ block: "nearest" });
        }
    });

    function close() {
        open = false;
        text = "";
    }

    function toggleOption(option: Option) {
        value = value.includes(option.value)
            ? value.filter((v) => v !== option.value)
            : [...value, option.value];
        text = "";
        highlighted = Math.max(
            0,
            items.findIndex((o) => o.value === option.value),
        );
        onchange?.(value);
    }

    function remove(v: string) {
        value = value.filter((x) => x !== v);
        onchange?.(value);
    }

    function onInput(event: Event) {
        text = (event.currentTarget as HTMLInputElement).value;
        open = true;
        highlighted = 0;
    }

    function onKeydown(event: KeyboardEvent) {
        if (event.key === "ArrowDown") {
            event.preventDefault();

            if (!open) {
                open = true;
            } else {
                highlighted = Math.min(items.length - 1, highlighted + 1);
            }
        } else if (event.key === "ArrowUp") {
            event.preventDefault();
            highlighted = Math.max(0, highlighted - 1);
        } else if (event.key === "Enter") {
            // Never submit the surrounding form from this field.
            event.preventDefault();

            if (open && items[highlighted]) {
                toggleOption(items[highlighted]);
            }
        } else if (event.key === "Escape" && open) {
            event.preventDefault();
            event.stopPropagation(); // do not close the dialog
            close();
        } else if (
            event.key === "Backspace" &&
            text === "" &&
            value.length > 0
        ) {
            remove(value[value.length - 1]);
        } else if (event.key === "Tab") {
            close();
        }
    }

    function toggleList() {
        if (open) {
            close();
        } else {
            open = true;
            root
                ?.querySelector<HTMLInputElement>("input:not([type=hidden])")
                ?.focus();
        }
    }
</script>

<svelte:window
    onpointerdown={(event) => {
        if (open && root && !root.contains(event.target as Node)) {
            close();
        }
    }}
/>

<div bind:this={root} class={cn("relative", className)}>
    {#each value as v (v)}
        <input type="hidden" {name} value={v} />
    {/each}

    <div class="relative">
        <Input
            {id}
            value={text}
            {placeholder}
            class={cn("pr-9", inputClass)}
            autocomplete="off"
            role="combobox"
            aria-expanded={open}
            aria-autocomplete="list"
            aria-controls={id ? `${id}-listbox` : undefined}
            onfocus={() => (open = true)}
            oninput={onInput}
            onkeydown={onKeydown}
        />
        <button
            type="button"
            tabindex="-1"
            class="absolute inset-y-0 right-0 flex w-9 items-center justify-center text-muted-foreground"
            aria-label="Buka daftar"
            onclick={toggleList}
        >
            <ChevronDown class="size-4" />
        </button>

        {#if open}
            <ul
                bind:this={listEl}
                id={id ? `${id}-listbox` : undefined}
                role="listbox"
                aria-multiselectable="true"
                class="absolute top-full z-50 mt-1 max-h-56 w-full overflow-y-auto rounded-xl border bg-popover p-1 text-popover-foreground shadow-md"
            >
                {#each items as item, i (item.value)}
                    <!-- svelte-ignore a11y_click_events_have_key_events -->
                    <li
                        role="option"
                        tabindex="-1"
                        aria-selected={value.includes(item.value)}
                        class={cn(
                            "flex cursor-pointer items-center gap-2 rounded-lg px-3 py-2 text-sm",
                            i === highlighted &&
                                "bg-accent text-accent-foreground",
                        )}
                        onmouseenter={() => (highlighted = i)}
                        onmousedown={(event) => {
                            event.preventDefault(); // keep focus in the input
                            toggleOption(item);
                        }}
                    >
                        <span class="min-w-0 flex-1 break-words sm:truncate">
                            {item.label}
                        </span>
                        {#if item.hint}
                            <span
                                class={cn(
                                    "shrink-0 font-mono text-xs text-muted-foreground",
                                    hideHintOnMobile && "hidden sm:inline",
                                )}
                            >
                                {item.hint}
                            </span>
                        {/if}
                        {#if value.includes(item.value)}
                            <Check class="size-4 shrink-0" />
                        {/if}
                    </li>
                {:else}
                    <li class="px-3 py-2 text-sm text-muted-foreground">
                        {emptyText}
                    </li>
                {/each}
            </ul>
        {/if}
    </div>

    {#if selected.length > 0}
        <ul class="mt-2 flex flex-wrap gap-1.5">
            {#each selected as item (item.value)}
                <li
                    class="inline-flex max-w-full items-center gap-1.5 rounded-full border bg-muted py-0.5 pr-1 pl-2.5 text-xs font-medium"
                >
                    {#if item.chipPrefix}
                        <span
                            class="hidden shrink-0 font-normal text-muted-foreground sm:inline"
                        >
                            {item.chipPrefix}
                        </span>
                    {/if}
                    <span class="truncate">{item.chipLabel ?? item.label}</span>
                    {#if item.chipHint}
                        <span
                            class="hidden shrink-0 font-mono text-[11px] font-normal text-muted-foreground sm:inline"
                        >
                            {item.chipHint}
                        </span>
                    {/if}
                    <button
                        type="button"
                        class="flex size-5 shrink-0 items-center justify-center rounded-full text-muted-foreground hover:bg-background hover:text-foreground"
                        aria-label="Hapus {item.chipLabel ?? item.label}"
                        onclick={() => remove(item.value)}
                    >
                        <X class="size-3.5" />
                    </button>
                </li>
            {/each}
        </ul>
    {/if}
</div>
