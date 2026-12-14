<script lang="ts">
    import Check from "@lucide/svelte/icons/check";
    import ChevronDown from "@lucide/svelte/icons/chevron-down";
    import Plus from "@lucide/svelte/icons/plus";
    import { Input } from "@/components/ui/input";
    import { cn } from "@/lib/utils";

    type Item = { kind: "option" | "create"; label: string };

    let {
        id,
        name,
        value = $bindable(""),
        options = [],
        placeholder = "",
        maxlength,
        required = false,
        createLabel = "Tambah",
        emptyText = "Ketik untuk menambah data baru.",
        class: className = "",
    }: {
        id?: string;
        name?: string;
        value?: string;
        options?: string[];
        placeholder?: string;
        maxlength?: number;
        required?: boolean;
        createLabel?: string;
        emptyText?: string;
        class?: string;
    } = $props();

    let open = $state(false);
    let filtering = $state(false); // true only after the user typed something
    let highlighted = $state(0);
    let root = $state<HTMLDivElement>();
    let listEl = $state<HTMLUListElement>();

    const query = $derived(value.trim());

    const items = $derived.by((): Item[] => {
        const needle = query.toLowerCase();
        const matches = filtering
            ? options.filter((o) => o.toLowerCase().includes(needle))
            : options;
        const exists = options.some((o) => o.toLowerCase() === needle);
        const list: Item[] = matches.map((label) => ({
            kind: "option",
            label,
        }));

        if (query !== "" && !exists) {
            list.unshift({ kind: "create", label: query });
        }

        return list;
    });

    // Keep the highlighted row visible while moving with the arrow keys.
    $effect(() => {
        if (open) {
            listEl?.children[highlighted]?.scrollIntoView({ block: "nearest" });
        }
    });

    function openList() {
        open = true;
        highlighted = 0;
    }

    function select(item: Item) {
        value = item.label;
        open = false;
        filtering = false;
    }

    function onInput() {
        filtering = true;
        openList();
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
        } else if (event.key === "Enter" && open && items[highlighted]) {
            event.preventDefault();
            select(items[highlighted]);
        } else if (event.key === "Escape" && open) {
            event.preventDefault();
            event.stopPropagation();
            open = false;
        } else if (event.key === "Tab") {
            open = false;
        }
    }

    function toggle() {
        if (open) {
            open = false;
        } else {
            filtering = false;
            openList();
            root?.querySelector("input")?.focus();
        }
    }
</script>

<svelte:window
    onpointerdown={(event) => {
        if (open && root && !root.contains(event.target as Node)) {
            open = false;
        }
    }}
/>

<div bind:this={root} class={cn("relative", className)}>
    <Input
        {id}
        {name}
        {placeholder}
        {maxlength}
        {required}
        bind:value
        class="pr-9"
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
            id={id ? `${id}-listbox` : undefined}
            role="listbox"
            class="absolute top-full z-50 mt-1 max-h-56 w-full overflow-y-auto rounded-xl border bg-popover p-1 text-popover-foreground shadow-md"
        >
            {#each items as item, i (item.kind + item.label)}
                <!-- svelte-ignore a11y_click_events_have_key_events -->
                <li
                    role="option"
                    tabindex="-1"
                    aria-selected={item.kind === "option" &&
                        item.label === value}
                    class={cn(
                        "flex cursor-pointer items-center gap-2 rounded-lg px-3 py-2 text-sm",
                        i === highlighted && "bg-accent text-accent-foreground",
                    )}
                    onmouseenter={() => (highlighted = i)}
                    onmousedown={(event) => {
                        event.preventDefault(); // keep focus in the input
                        select(item);
                    }}
                >
                    {#if item.kind === "create"}
                        <Plus class="size-4 shrink-0 text-primary" />
                        <span class="truncate">
                            {createLabel} “{item.label}”
                        </span>
                    {:else}
                        <span class="truncate">{item.label}</span>
                        {#if item.label === value}
                            <Check class="ml-auto size-4 shrink-0" />
                        {/if}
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
