<script lang="ts">
    import ChevronLeft from "@lucide/svelte/icons/chevron-left";
    import ChevronRight from "@lucide/svelte/icons/chevron-right";
    import { Button } from "@/components/ui/button";
    import {
        Select,
        SelectContent,
        SelectItem,
        SelectTrigger,
    } from "@/components/ui/select";

    type PageItem = number | "start-gap" | "end-gap";

    let {
        total,
        page = $bindable(1),
        perPage = $bindable(10),
        perPageOptions = [5, 10, 25],
    }: {
        total: number;
        page?: number;
        perPage?: number;
        perPageOptions?: number[];
    } = $props();

    const pageCount = $derived(Math.max(1, Math.ceil(total / perPage)));
    const safePage = $derived(Math.min(Math.max(page, 1), pageCount));
    const rangeStart = $derived(total === 0 ? 0 : (safePage - 1) * perPage + 1);
    const rangeEnd = $derived(Math.min(safePage * perPage, total));

    // If the page falls out of range (a filter, or the last row was deleted), pull it back.
    $effect(() => {
        if (page !== safePage) {
            page = safePage;
        }
    });

    // At most 7 slots: 1 … 4 5 6 … 20
    const items = $derived.by((): PageItem[] => {
        const last = pageCount;

        if (last <= 7) {
            return Array.from({ length: last }, (_, i) => i + 1);
        }

        if (safePage <= 4) {
            return [1, 2, 3, 4, 5, "end-gap", last];
        }

        if (safePage >= last - 3) {
            return [
                1,
                "start-gap",
                last - 4,
                last - 3,
                last - 2,
                last - 1,
                last,
            ];
        }

        return [
            1,
            "start-gap",
            safePage - 1,
            safePage,
            safePage + 1,
            "end-gap",
            last,
        ];
    });

    function changePerPage(value: string) {
        perPage = Number(value);
        page = 1;
    }
</script>

<div
    class="flex flex-col items-center gap-3 text-muted-foreground md:flex-row md:justify-between"
>
    <div class="flex flex-col items-center gap-2 sm:flex-row sm:gap-4">
        <div class="flex items-center gap-2 text-xs">
            <span>Tampilkan</span>
            <Select
                type="single"
                value={String(perPage)}
                onValueChange={changePerPage}
            >
                <SelectTrigger
                    size="sm"
                    class="w-20 text-xs font-semibold data-[size=sm]:h-8 data-[size=sm]:rounded-xl"
                    aria-label="Jumlah baris per halaman"
                >
                    {perPage}
                </SelectTrigger>
                <SelectContent>
                    {#each perPageOptions as option (option)}
                        <SelectItem
                            value={String(option)}
                            label={String(option)}
                        />
                    {/each}
                </SelectContent>
            </Select>
            <span>baris</span>
        </div>

        <span class="text-xs">
            {#if total > 0}
                Menampilkan {rangeStart}–{rangeEnd} dari {total}
            {:else}
                Tidak ada data
            {/if}
        </span>
    </div>

    <nav aria-label="Navigasi halaman" class="flex items-center gap-1">
        <Button
            variant="outline"
            size="icon"
            aria-label="Halaman sebelumnya"
            disabled={safePage <= 1}
            onclick={() => (page = safePage - 1)}
        >
            <ChevronLeft />
        </Button>

        {#each items as item (item)}
            {#if typeof item === "number"}
                <Button
                    variant={item === safePage ? "default" : "outline"}
                    size="icon"
                    class="tabular-nums"
                    aria-label="Halaman {item}"
                    aria-current={item === safePage ? "page" : undefined}
                    onclick={() => (page = item)}
                >
                    {item}
                </Button>
            {:else}
                <span
                    class="flex size-8 items-center justify-center text-xs"
                    aria-hidden="true"
                >
                    …
                </span>
            {/if}
        {/each}

        <Button
            variant="outline"
            size="icon"
            aria-label="Halaman berikutnya"
            disabled={safePage >= pageCount}
            onclick={() => (page = safePage + 1)}
        >
            <ChevronRight />
        </Button>
    </nav>
</div>
