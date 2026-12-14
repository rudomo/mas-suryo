<script lang="ts">
    import Check from "@lucide/svelte/icons/check";
    import ChevronDown from "@lucide/svelte/icons/chevron-down";
    import type { Snippet } from "svelte";
    import { Input } from "@/components/ui/input";
    import { cn } from "@/lib/utils";

    type Option = {
        value: string;
        label: string;
        hint?: string | null;
        /** Extra searchable text that is not shown (e.g. a kode barang). */
        keywords?: string | null;
    };

    let {
        id,
        name,
        value = $bindable(""),
        options = [],
        placeholder = "Pilih…",
        required = false,
        emptyText = "Tidak ada hasil.",
        onchange,
        class: className = "",
        inputClass = "",
        hideHintOnMobile = false,
        actions,
    }: {
        id?: string;
        name?: string;
        value?: string;
        options?: Option[];
        placeholder?: string;
        required?: boolean;
        emptyText?: string;
        onchange?: (value: string) => void;
        class?: string;
        inputClass?: string;
        /** Hide each option's hint below the sm breakpoint, so a long hint cannot squeeze the label out. */
        hideHintOnMobile?: boolean;
        /** Extra buttons drawn inside the box, left of the chevron (e.g. a QR scan button). */
        actions?: Snippet;
    } = $props();

    let open = $state(false);
    let filtering = $state(false); // true only after the user typed something
    let text = $state("");
    let highlighted = $state(0);
    let root = $state<HTMLDivElement>();
    let listEl = $state<HTMLUListElement>();

    const selected = $derived(options.find((o) => o.value === value) ?? null);
    const shown = $derived(filtering ? text : (selected?.label ?? ""));

    const items = $derived.by(() => {
        if (!filtering) {
            return options;
        }

        const needle = text.trim().toLowerCase();

        if (needle === "") {
            return options;
        }

        return options.filter(
            (o) =>
                o.label.toLowerCase().includes(needle) ||
                (o.hint ?? "").toLowerCase().includes(needle) ||
                (o.keywords ?? "").toLowerCase().includes(needle),
        );
    });

    // Keep the highlighted row visible while moving with the arrow keys.
    $effect(() => {
        if (open) {
            listEl?.children[highlighted]?.scrollIntoView({ block: "nearest" });
        }
    });

    function openList() {
        open = true;
        highlighted = Math.max(
            0,
            items.findIndex((o) => o.value === value),
        );
    }

    function close() {
        open = false;
        filtering = false;
    }

    function pick(option: Option) {
        value = option.value;
        close();
        onchange?.(option.value);
    }

    function onInput(event: Event) {
        text = (event.currentTarget as HTMLInputElement).value;
        filtering = true;
        open = true;
        highlighted = 0;
    }

    /**
     * Types `value` into the search for the caller (e.g. after a QR scan): a single match is
     * picked right away, otherwise the list opens filtered so the user can choose.
     */
    export function applySearch(value: string) {
        text = value;
        filtering = true;
        highlighted = 0;

        if (items.length === 1) {
            pick(items[0]);

            return;
        }

        open = true;
    }

    function onKeydown(event: KeyboardEvent) {
        if (event.key === "ArrowDown") {
            event.preventDefault();

            if (!open) {
                openList();
            } else {
                highlighted = Math.min(items.length - 1, highlighted + 1);
            }
        } else if (event.key === "ArrowUp") {
            event.preventDefault();
            highlighted = Math.max(0, highlighted - 1);
        } else if (event.key === "Enter" && open) {
            // Never submit the surrounding form while the list is open.
            event.preventDefault();

            if (items[highlighted]) {
                pick(items[highlighted]);
            }
        } else if (event.key === "Escape" && open) {
            event.preventDefault();
            event.stopPropagation();
            close();
        } else if (event.key === "Tab") {
            close();
        }
    }

    /**
     * Shows the list in the browser's top layer (Popover API) and pins it under (or, when
     * there is no room, above) the input. Top-layer elements are neither clipped by a
     * scrolling parent nor shifted by a transformed one, so inside a dialog the list now
     * floats over the dialog instead of growing its scroll area.
     */
    function popup(node: HTMLElement) {
        const gap = 4;
        const margin = 8;
        const limit = 224; // 14rem, the old max-h-56

        function place() {
            if (!root) {
                return;
            }

            const rect = root.getBoundingClientRect();
            const below = window.innerHeight - rect.bottom - gap - margin;
            const above = rect.top - gap - margin;
            const up =
                below < Math.min(limit, node.scrollHeight) && above > below;

            node.style.left = `${rect.left}px`;
            node.style.right = "auto";
            node.style.width = `${rect.width}px`;
            node.style.maxHeight = `${Math.max(96, Math.min(limit, up ? above : below))}px`;

            if (up) {
                node.style.top = "auto";
                node.style.bottom = `${window.innerHeight - rect.top + gap}px`;
            } else {
                node.style.bottom = "auto";
                node.style.top = `${rect.bottom + gap}px`;
            }
        }

        try {
            node.showPopover();
        } catch {
            // Already shown, or no Popover API: fall back to plain fixed positioning.
        }

        place();

        // Capture phase so that scrolling any ancestor (the dialog body) re-pins the list.
        window.addEventListener("scroll", place, true);
        window.addEventListener("resize", place);

        return {
            destroy() {
                window.removeEventListener("scroll", place, true);
                window.removeEventListener("resize", place);
            },
        };
    }

    function toggle() {
        if (open) {
            close();
        } else {
            filtering = false;
            openList();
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
    <input type="hidden" {name} {value} />
    <Input
        {id}
        value={shown}
        {placeholder}
        {required}
        class={cn(actions ? "pr-18" : "pr-9", inputClass)}
        autocomplete="off"
        role="combobox"
        aria-expanded={open}
        aria-autocomplete="list"
        aria-controls={id ? `${id}-listbox` : undefined}
        onfocus={() => {
            filtering = false;
            openList();
        }}
        oninput={onInput}
        onkeydown={onKeydown}
    />
    {#if actions}
        <!-- Close the list first: it sits in the top layer, above any dialog the action opens. -->
        <!-- svelte-ignore a11y_no_static_element_interactions -->
        <div
            class="absolute inset-y-0 right-9 flex items-center"
            onpointerdown={close}
        >
            {@render actions()}
        </div>
    {/if}
    <button
        type="button"
        tabindex="-1"
        class="absolute inset-y-0 right-0 flex w-9 items-center justify-center text-muted-foreground"
        aria-label="Buka daftar"
        onclick={toggle}
    >
        <ChevronDown class="size-4" />
    </button>

    {#if open}
        <ul
            bind:this={listEl}
            use:popup
            popover="manual"
            id={id ? `${id}-listbox` : undefined}
            role="listbox"
            class="fixed z-50 m-0 overflow-y-auto rounded-xl border bg-popover p-1 text-popover-foreground shadow-md"
        >
            {#each items as item, i (item.value)}
                <!-- svelte-ignore a11y_click_events_have_key_events -->
                <li
                    role="option"
                    tabindex="-1"
                    aria-selected={item.value === value}
                    class={cn(
                        "flex cursor-pointer items-center gap-2 rounded-lg px-3 py-2 text-sm",
                        i === highlighted && "bg-accent text-accent-foreground",
                    )}
                    onmouseenter={() => (highlighted = i)}
                    onmousedown={(event) => {
                        event.preventDefault(); // keep focus in the input
                        pick(item);
                    }}
                >
                    <span class="min-w-0 flex-1 truncate">{item.label}</span>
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
                    {#if item.value === value}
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
