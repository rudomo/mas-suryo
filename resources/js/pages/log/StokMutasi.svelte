<script module lang="ts">
    import { index } from "@/routes/log/stok_mutasi";

    export const layout = {
        breadcrumbs: [
            {
                title: "Log Habis Pakai",
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { parseDate } from "@internationalized/date";
    import { router } from "@inertiajs/svelte";
    import ArrowDown from "@lucide/svelte/icons/arrow-down";
    import ArrowUp from "@lucide/svelte/icons/arrow-up";
    import CalendarIcon from "@lucide/svelte/icons/calendar";
    import Funnel from "@lucide/svelte/icons/funnel";
    import Search from "@lucide/svelte/icons/search";
    import type { DateRange } from "bits-ui";
    import { untrack } from "svelte";
    import AppHead from "@/components/AppHead.svelte";
    import DataPagination from "@/components/DataPagination.svelte";
    import MutasiTipeBadge from "@/components/MutasiTipeBadge.svelte";
    import ScanButton from "@/components/ScanButton.svelte";
    import { Button } from "@/components/ui/button";
    import { Input } from "@/components/ui/input";
    import {
        Popover,
        PopoverContent,
        PopoverTrigger,
    } from "@/components/ui/popover";
    import { RangeCalendar } from "@/components/ui/range-calendar";
    import {
        Select,
        SelectContent,
        SelectItem,
        SelectTrigger,
    } from "@/components/ui/select";
    import {
        Table,
        TableBody,
        TableCell,
        TableHead,
        TableHeader,
        TableRow,
    } from "@/components/ui/table";
    import { isValidSerial } from "@/lib/kodeScan";
    import { cn } from "@/lib/utils";

    type SortKey = "tanggal" | "barang" | "tipe" | "jumlah" | "user";
    type Row = {
        id: number;
        tanggal: string;
        tipe: "masuk" | "keluar" | "koreksi";
        jumlah: number;
        catatan: string | null;
        barang_nama: string;
        barang_dihapus: boolean;
        kategori_nama: string;
        satuan: string;
        lokasi_simpan: string | null;
        user_nama: string;
    };
    type BarangOption = { id: number; label: string };

    let {
        mutasis,
        totalAll,
        filters,
        barangOptions,
    }: {
        mutasis: {
            data: Row[];
            total: number;
            current_page: number;
            per_page: number;
        };
        totalAll: number;
        filters: {
            q: string;
            barang: string;
            tipe: string;
            dari: string;
            sampai: string;
            sort: SortKey;
            dir: "asc" | "desc";
        };
        barangOptions: BarangOption[];
    } = $props();

    const tipeOptions = [
        { value: "masuk", label: "Stok Masuk" },
        { value: "keluar", label: "Stok Keluar" },
        { value: "koreksi", label: "Koreksi" },
    ];

    const numberFormat = new Intl.NumberFormat("id-ID", {
        maximumFractionDigits: 2,
    });
    const fmt = (value: number) => numberFormat.format(value);

    const dateFormat = new Intl.DateTimeFormat("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric",
    });

    function fmtDate(iso: string) {
        const [y, m, d] = iso.split("-").map(Number);

        return dateFormat.format(new Date(y, m - 1, d));
    }

    /** Signed quantity as shown in the log: keluar is negative, koreksi keeps its own sign. */
    const signedQty = (row: Row) =>
        row.tipe === "keluar" ? -row.jumlah : row.jumlah;

    /* ---------- list: everything is done on the server, the URL holds the state ---------- */
    let search = $state(filters.q);
    let barangFilter = $state(filters.barang || "all");
    let tipeFilter = $state(filters.tipe || "all");
    let dari = $state(filters.dari);
    let sampai = $state(filters.sampai);
    let range = $state<DateRange>({
        start: filters.dari ? parseDate(filters.dari) : undefined,
        end: filters.sampai ? parseDate(filters.sampai) : undefined,
    });
    let rangeOpen = $state(false);
    let sortKey = $state<SortKey>(filters.sort);
    let sortDir = $state<"asc" | "desc">(filters.dir);
    let page = $state(mutasis.current_page);
    let perPage = $state(mutasis.per_page);
    // A deep link (?barang=ID) opens the drawer so the active filter is visible.
    let filtersOpen = $state(filters.barang !== "");
    let expandedId = $state<number | null>(null);

    const hasRange = $derived(dari !== "" || sampai !== "");
    const activeFilterCount = $derived(
        [barangFilter !== "all", tipeFilter !== "all", hasRange].filter(Boolean)
            .length,
    );
    const hasActiveFilters = $derived(
        activeFilterCount > 0 || search.trim() !== "",
    );

    function apply() {
        const params: Record<string, string | number> = {};

        if (search.trim() !== "") params.q = search.trim();
        if (barangFilter !== "all") params.barang = barangFilter;
        if (tipeFilter !== "all") params.tipe = tipeFilter;
        if (dari !== "") params.dari = dari;
        if (sampai !== "") params.sampai = sampai;
        if (sortKey !== "tanggal" || sortDir !== "desc") {
            params.sort = sortKey;
            params.dir = sortDir;
        }
        if (page > 1) params.page = page;
        if (perPage !== 10) params.per_page = perPage;

        router.get(index().url, params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ["mutasis", "filters"],
        });
    }

    // Page or page size changed (DataPagination binds both): load it.
    $effect(() => {
        if (page !== mutasis.current_page || perPage !== mutasis.per_page) {
            untrack(apply);
        }
    });

    // A filter, the search or the sort changed: back to page 1 and reload.
    function changed() {
        if (page !== 1) {
            page = 1; // the effect above performs the visit
        } else {
            apply();
        }
    }

    let searchTimer: ReturnType<typeof setTimeout> | undefined;

    function onSearchInput() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(changed, 300);
    }

    function onRangeChange(value: DateRange) {
        // The first click only sets the start; apply once both ends are chosen.
        if (value.start && value.end) {
            dari = value.start.toString();
            sampai = value.end.toString();
            rangeOpen = false;
            changed();
        }
    }

    function clearRange() {
        range = { start: undefined, end: undefined };
        dari = "";
        sampai = "";
        rangeOpen = false;
        changed();
    }

    function resetFilters() {
        clearTimeout(searchTimer);
        search = "";
        barangFilter = "all";
        tipeFilter = "all";
        range = { start: undefined, end: undefined };
        dari = "";
        sampai = "";
        changed();
    }

    function toggleSort(key: SortKey) {
        if (sortKey === key) {
            sortDir = sortDir === "asc" ? "desc" : "asc";
        } else {
            sortKey = key;
            sortDir = key === "tanggal" ? "desc" : "asc";
        }
        changed();
    }

    const barangLabel = $derived(
        barangFilter === "all"
            ? "Semua barang"
            : (barangOptions.find((o) => String(o.id) === barangFilter)
                  ?.label ?? "Semua barang"),
    );
    const tipeLabel = $derived(
        tipeFilter === "all"
            ? "Semua tipe mutasi"
            : (tipeOptions.find((o) => o.value === tipeFilter)?.label ??
                  "Semua tipe mutasi"),
    );
    const rangeLabel = $derived.by(() => {
        if (!hasRange) return "Semua tanggal";
        if (dari !== "" && dari === sampai) return fmtDate(dari);

        return `${dari ? fmtDate(dari) : "…"} – ${sampai ? fmtDate(sampai) : "…"}`;
    });

    const emptyText = $derived(
        hasActiveFilters
            ? "Tidak ada riwayat mutasi yang cocok."
            : "Belum ada catatan mutasi stok.",
    );
</script>

{#snippet sortLabel(label: string, key: SortKey)}
    <button
        type="button"
        class="inline-flex items-center gap-1 uppercase"
        onclick={() => toggleSort(key)}
    >
        {label}
        {#if sortKey === key}
            {#if sortDir === "asc"}
                <ArrowUp class="size-3.5" />
            {:else}
                <ArrowDown class="size-3.5" />
            {/if}
        {/if}
    </button>
{/snippet}

{#snippet qty(row: Row)}
    {@const signed = signedQty(row)}
    <span
        class={cn(
            "font-mono font-bold",
            signed >= 0
                ? "text-emerald-700 dark:text-emerald-400"
                : "text-amber-700 dark:text-amber-400",
        )}
    >
        {signed > 0 ? "+" : ""}{fmt(signed)}
        {row.satuan}
    </span>
{/snippet}

<AppHead title="Log Habis Pakai" />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">
                Log Habis Pakai
            </h1>
            <p class="text-sm text-muted-foreground">
                Riwayat otomatis penambahan, pemakaian, dan koreksi stok barang
                habis pakai.
            </p>
        </div>
        <span
            class="inline-flex shrink-0 items-center rounded-xl border bg-muted px-3 py-1.5 text-xs font-semibold text-muted-foreground"
        >
            {fmt(totalAll)} mutasi tercatat
        </span>
    </div>

    <div class="rounded-2xl border bg-card p-3.5 shadow-xs sm:p-4">
        <div class="flex items-center justify-end gap-2.5">
            <div class="relative max-w-full flex-1 sm:w-96 sm:flex-initial">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    type="search"
                    placeholder="Cari barang, kode, kategori, pencatat, catatan…"
                    class="h-8 pr-9 pl-9 text-xs md:text-xs"
                    bind:value={search}
                    oninput={onSearchInput}
                />
                <div
                    class="absolute inset-y-0 right-0.5 flex items-center"
                >
                    <ScanButton
                        onscan={(scanned) => {
                            search = scanned;
                            clearTimeout(searchTimer);
                            changed();
                        }}
                        title="Pindai QR Barang"
                        validate={isValidSerial}
                        rejectedText="QR terdeteksi, tetapi isinya tidak dapat dipakai untuk mencari."
                        class="size-7 rounded-lg border-transparent bg-transparent text-muted-foreground shadow-none active:not-aria-[haspopup]:translate-y-0 dark:border-transparent dark:bg-transparent"
                    />
                </div>
            </div>

            <Button
                type="button"
                variant="outline"
                class="shrink-0 max-sm:px-2.5"
                aria-label="Filter"
                aria-expanded={filtersOpen}
                aria-controls="mutasi-filter-drawer"
                onclick={() => (filtersOpen = !filtersOpen)}
            >
                <Funnel class="size-4" />
                <span class="hidden sm:inline"> Filter </span>

                {#if activeFilterCount > 0}
                    <span
                        class="ml-0.5 rounded-full bg-primary px-1.5 py-0.5 text-[10px] leading-none font-bold text-primary-foreground"
                    >
                        {activeFilterCount}
                    </span>
                {/if}
            </Button>
        </div>

        {#if filtersOpen}
            <div
                id="mutasi-filter-drawer"
                class="mt-3 flex flex-col items-stretch gap-2.5 border-t pt-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-end"
            >
                <Select
                    type="single"
                    value={barangFilter}
                    onValueChange={(v) => {
                        barangFilter = v;
                        changed();
                    }}
                >
                    <SelectTrigger
                        size="sm"
                        class="w-full text-xs font-semibold data-[size=sm]:h-8 data-[size=sm]:rounded-xl sm:w-64"
                        aria-label="Filter barang"
                    >
                        <span class="truncate">{barangLabel}</span>
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all" label="Semua barang" />
                        {#each barangOptions as option (option.id)}
                            <SelectItem
                                value={String(option.id)}
                                label={option.label}
                            />
                        {/each}
                    </SelectContent>
                </Select>

                <Select
                    type="single"
                    value={tipeFilter}
                    onValueChange={(v) => {
                        tipeFilter = v;
                        changed();
                    }}
                >
                    <SelectTrigger
                        size="sm"
                        class="w-full text-xs font-semibold data-[size=sm]:h-8 data-[size=sm]:rounded-xl sm:w-48"
                        aria-label="Filter tipe mutasi"
                    >
                        {tipeLabel}
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all" label="Semua tipe mutasi" />
                        {#each tipeOptions as option (option.value)}
                            <SelectItem
                                value={option.value}
                                label={option.label}
                            />
                        {/each}
                    </SelectContent>
                </Select>

                <Popover bind:open={rangeOpen}>
                    <PopoverTrigger>
                        {#snippet child({ props })}
                            <Button
                                {...props}
                                type="button"
                                variant="outline"
                                aria-label="Filter rentang tanggal"
                                class="h-8 w-full justify-start gap-2 rounded-xl text-xs font-semibold sm:w-60"
                            >
                                <CalendarIcon class="size-4" />
                                <span
                                    class={hasRange
                                        ? ""
                                        : "font-normal text-muted-foreground"}
                                >
                                    {rangeLabel}
                                </span>
                            </Button>
                        {/snippet}
                    </PopoverTrigger>
                    <PopoverContent align="end" class="w-auto p-0">
                        <RangeCalendar
                            bind:value={range}
                            locale="id-ID"
                            weekStartsOn={1}
                            onValueChange={onRangeChange}
                        />
                        <div class="flex justify-end border-t p-2">
                            <Button
                                type="button"
                                size="sm"
                                variant="ghost"
                                disabled={!hasRange}
                                onclick={clearRange}
                            >
                                Hapus tanggal
                            </Button>
                        </div>
                    </PopoverContent>
                </Popover>

                <Button
                    type="button"
                    variant="outline"
                    class="shrink-0"
                    disabled={!hasActiveFilters}
                    onclick={resetFilters}
                >
                    Reset
                </Button>
            </div>
        {/if}
    </div>

    <!-- Desktop table -->
    <div
        class="hidden overflow-hidden rounded-2xl border bg-card shadow-xs md:block"
    >
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>
                        {@render sortLabel("Tanggal", "tanggal")}
                    </TableHead>
                    <TableHead>
                        {@render sortLabel("Barang", "barang")}
                    </TableHead>
                    <TableHead>{@render sortLabel("Tipe", "tipe")}</TableHead>
                    <TableHead class="text-right">
                        {@render sortLabel("Jumlah", "jumlah")}
                    </TableHead>
                    <TableHead>
                        {@render sortLabel("Dicatat Oleh", "user")}
                    </TableHead>
                    <TableHead class="uppercase">Catatan</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {#each mutasis.data as row (row.id)}
                    <TableRow>
                        <TableCell class="font-medium whitespace-nowrap">
                            {fmtDate(row.tanggal)}
                        </TableCell>
                        <TableCell>
                            <div class="leading-snug font-semibold">
                                {row.barang_nama}
                                {#if row.barang_dihapus}
                                    <span
                                        class="text-xs font-normal text-muted-foreground"
                                    >
                                        (dihapus)
                                    </span>
                                {/if}
                            </div>
                            <div class="text-xs text-muted-foreground">
                                {row.kategori_nama}
                            </div>
                        </TableCell>
                        <TableCell>
                            <MutasiTipeBadge tipe={row.tipe} />
                        </TableCell>
                        <TableCell class="text-right whitespace-nowrap">
                            {@render qty(row)}
                        </TableCell>
                        <TableCell>{row.user_nama}</TableCell>
                        <TableCell
                            class="max-w-64 text-xs whitespace-normal text-muted-foreground"
                        >
                            {row.catatan ?? "-"}
                        </TableCell>
                    </TableRow>
                {:else}
                    <TableRow>
                        <TableCell
                            colspan={6}
                            class="py-10 text-center text-muted-foreground"
                        >
                            {emptyText}
                        </TableCell>
                    </TableRow>
                {/each}
            </TableBody>
        </Table>
    </div>

    <!-- Mobile cards -->
    <div class="space-y-3 md:hidden">
        {#each mutasis.data as row (row.id)}
            <button
                type="button"
                class="block w-full rounded-2xl border bg-card p-3 text-left shadow-xs"
                aria-expanded={expandedId === row.id}
                onclick={() =>
                    (expandedId = expandedId === row.id ? null : row.id)}
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-sm leading-snug font-semibold">
                            {row.barang_nama}
                            {#if row.barang_dihapus}
                                <span
                                    class="text-xs font-normal text-muted-foreground"
                                >
                                    (dihapus)
                                </span>
                            {/if}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {row.kategori_nama}
                        </p>
                    </div>
                    <div class="shrink-0 text-right text-sm">
                        {@render qty(row)}
                    </div>
                </div>

                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <MutasiTipeBadge tipe={row.tipe} />
                    <span class="text-xs text-muted-foreground">
                        {fmtDate(row.tanggal)}
                    </span>
                </div>

                {#if expandedId === row.id}
                    <dl class="mt-3 grid gap-2.5 border-t pt-3 text-xs">
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">
                                Lokasi Penyimpanan
                            </dt>
                            <dd class="font-medium">
                                {row.lokasi_simpan ?? "-"}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">Dicatat Oleh</dt>
                            <dd class="font-medium">{row.user_nama}</dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">Catatan</dt>
                            <dd class="font-medium">{row.catatan ?? "-"}</dd>
                        </div>
                    </dl>
                {/if}
            </button>
        {:else}
            <p
                class="rounded-2xl border bg-card py-10 text-center text-sm text-muted-foreground"
            >
                {emptyText}
            </p>
        {/each}
    </div>

    <DataPagination total={mutasis.total} bind:page bind:perPage />
</div>
