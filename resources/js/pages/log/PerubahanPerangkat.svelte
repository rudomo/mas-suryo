<script module lang="ts">
    import { index } from "@/routes/log/perubahan_perangkat";

    export const layout = {
        breadcrumbs: [{ title: "Perubahan Perangkat", href: index() }],
    };
</script>

<script lang="ts">
    import { Link, router } from "@inertiajs/svelte";
    import { parseDate } from "@internationalized/date";
    import ArrowDown from "@lucide/svelte/icons/arrow-down";
    import ArrowUp from "@lucide/svelte/icons/arrow-up";
    import CalendarIcon from "@lucide/svelte/icons/calendar";
    import Funnel from "@lucide/svelte/icons/funnel";
    import Search from "@lucide/svelte/icons/search";
    import type { DateRange } from "bits-ui";
    import { untrack } from "svelte";
    import AppHead from "@/components/AppHead.svelte";
    import CategoryIcon from "@/components/CategoryIcon.svelte";
    import DataPagination from "@/components/DataPagination.svelte";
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
    import { show as bastShow } from "@/routes/distribusi/bast";

    type Rincian = {
        label: string;
        sebelum: string | null;
        sesudah: string | null;
    };
    type Row = {
        id: number;
        waktu: string;
        jenis: string;
        jenis_label: string;
        barang_nama: string;
        kode: string;
        serial: string | null;
        kategori_nama: string | null;
        kategori_icon: string | null;
        dihapus: boolean;
        lokasi: string;
        lokasi_nama: string | null;
        bast_id: number | null;
        nomor_bast: string | null;
        oleh: string | null;
        catatan: string | null;
        rincian: Rincian[];
    };
    type Option = { value: string; label: string };

    let {
        logs,
        totalAll,
        filters,
        jenisOptions,
        lokasiOptions,
    }: {
        logs: {
            data: Row[];
            total: number;
            current_page: number;
            per_page: number;
        };
        totalAll: number;
        filters: {
            q: string;
            jenis: string;
            lokasi: string;
            dari: string;
            sampai: string;
            dir: "asc" | "desc";
        };
        jenisOptions: Option[];
        lokasiOptions: Option[];
    } = $props();

    const dateFormat = new Intl.DateTimeFormat("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric",
    });
    const dateTimeFormat = new Intl.DateTimeFormat("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });

    function fmtDate(iso: string) {
        const [y, m, d] = iso.split("-").map(Number);

        return dateFormat.format(new Date(y, m - 1, d));
    }

    // "2026-12-17 14:30:00" (app timezone, no offset) -> readable local text.
    const fmtDateTime = (value: string) =>
        dateTimeFormat.format(new Date(value.replace(" ", "T")));

    let search = $state(filters.q);
    let jenis = $state(filters.jenis || "all");
    let lokasi = $state(filters.lokasi || "all");
    let dari = $state(filters.dari);
    let sampai = $state(filters.sampai);
    let range = $state<DateRange>({
        start: filters.dari ? parseDate(filters.dari) : undefined,
        end: filters.sampai ? parseDate(filters.sampai) : undefined,
    });
    let rangeOpen = $state(false);
    let sortDir = $state<"asc" | "desc">(filters.dir);
    let page = $state(logs.current_page);
    let perPage = $state(logs.per_page);
    let filtersOpen = $state(
        filters.jenis !== "" ||
            filters.lokasi !== "" ||
            filters.dari !== "" ||
            filters.sampai !== "",
    );
    let expandedId = $state<number | null>(null);

    const hasRange = $derived(dari !== "" || sampai !== "");
    const rangeLabel = $derived.by(() => {
        if (!hasRange) return "Semua tanggal";
        if (dari !== "" && dari === sampai) return fmtDate(dari);

        return `${dari ? fmtDate(dari) : "…"} – ${sampai ? fmtDate(sampai) : "…"}`;
    });
    const activeFilterCount = $derived(
        [jenis !== "all", lokasi !== "all", hasRange].filter(Boolean).length,
    );
    const hasActiveFilters = $derived(
        activeFilterCount > 0 || search.trim() !== "",
    );
    const jenisLabel = $derived(
        jenisOptions.find((o) => o.value === jenis)?.label ?? "Semua jenis",
    );
    const lokasiLabel = $derived(
        lokasiOptions.find((o) => o.value === lokasi)?.label ?? "Semua lokasi",
    );
    const emptyText = $derived(
        hasActiveFilters
            ? "Tidak ada perubahan yang cocok."
            : "Belum ada perubahan perangkat.",
    );

    function apply() {
        const params: Record<string, string | number> = {};

        if (search.trim() !== "") params.q = search.trim();
        if (jenis !== "all") params.jenis = jenis;
        if (lokasi !== "all") params.lokasi = lokasi;
        if (dari !== "") params.dari = dari;
        if (sampai !== "") params.sampai = sampai;
        if (sortDir !== "desc") params.dir = sortDir;
        if (page > 1) params.page = page;
        if (perPage !== 10) params.per_page = perPage;

        router.get(index().url, params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ["logs", "filters", "lokasiOptions", "totalAll"],
        });
    }

    // Page or page size changed (DataPagination binds both): load it.
    $effect(() => {
        if (page !== logs.current_page || perPage !== logs.per_page) {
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

    function toggleSort() {
        sortDir = sortDir === "asc" ? "desc" : "asc";
        changed();
    }

    function resetFilters() {
        clearTimeout(searchTimer);
        search = "";
        jenis = "all";
        lokasi = "all";
        range = { start: undefined, end: undefined };
        dari = "";
        sampai = "";
        changed();
    }
</script>

{#snippet jenisBadge(row: Row)}
    <span
        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold whitespace-normal"
    >
        {row.jenis_label}
    </span>
{/snippet}

{#snippet bastLink(row: Row)}
    {#if row.bast_id !== null}
        <Link
            href={bastShow(row.bast_id).url}
            class="text-primary underline-offset-4 hover:underline"
        >
            {row.nomor_bast}
        </Link>
    {:else}
        {row.nomor_bast ?? "-"}
    {/if}
{/snippet}

{#snippet dihapusBadge()}
    <span
        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap text-muted-foreground"
    >
        Dihapus
    </span>
{/snippet}

{#snippet rincian(row: Row)}
    <ul class="space-y-1 text-xs [overflow-wrap:anywhere]">
        {#each row.rincian as item (item.label)}
            <li>
                <span class="text-muted-foreground">{item.label}:</span>
                {#if row.jenis === "ubah" || item.sesudah !== null}
                    {item.sebelum ?? "-"} → <b>{item.sesudah ?? "-"}</b>
                {:else}
                    {item.sebelum}
                {/if}
            </li>
        {/each}
    </ul>
    {#if row.oleh}
        <div class="mt-1 text-xs text-muted-foreground">oleh {row.oleh}</div>
    {/if}
    {#if row.catatan}
        <p class="mt-1.5 text-xs whitespace-pre-line [overflow-wrap:anywhere]">
            <span class="text-muted-foreground">Alasan:</span>
            {row.catatan}
        </p>
    {/if}
{/snippet}

<AppHead title="Perubahan Perangkat" />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">
                Perubahan Perangkat
            </h1>
            <p class="text-sm text-muted-foreground">
                Catatan perubahan data perangkat terpasang dan penghapusan draft
                BAST.
            </p>
        </div>
        <span
            class="inline-flex shrink-0 items-center rounded-xl border bg-muted px-3 py-1.5 text-xs font-semibold text-muted-foreground"
        >
            {totalAll} catatan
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
                    placeholder="Cari perangkat, SN, kode, no. BAST…"
                    class="h-8 pr-9 pl-9 text-xs md:text-xs"
                    bind:value={search}
                    oninput={onSearchInput}
                />
                <div class="absolute inset-y-0 right-0.5 flex items-center">
                    <ScanButton
                        onscan={(scanned) => {
                            search = scanned;
                            clearTimeout(searchTimer);
                            changed();
                        }}
                        title="Pindai QR Perangkat"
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
                aria-controls="perubahan-filter-drawer"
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
                id="perubahan-filter-drawer"
                class="mt-3 flex flex-col items-stretch gap-2.5 border-t pt-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-end"
            >
                <Select
                    type="single"
                    value={jenis}
                    onValueChange={(v) => {
                        jenis = v;
                        changed();
                    }}
                >
                    <SelectTrigger
                        size="sm"
                        class="w-full text-xs font-semibold data-[size=sm]:h-8 data-[size=sm]:rounded-xl sm:w-52"
                        aria-label="Filter jenis perubahan"
                    >
                        {jenisLabel}
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all" label="Semua jenis" />
                        {#each jenisOptions as option (option.value)}
                            <SelectItem value={option.value} label={option.label} />
                        {/each}
                    </SelectContent>
                </Select>

                <Select
                    type="single"
                    value={lokasi}
                    onValueChange={(v) => {
                        lokasi = v;
                        changed();
                    }}
                >
                    <SelectTrigger
                        size="sm"
                        class="w-full text-xs font-semibold data-[size=sm]:h-8 data-[size=sm]:rounded-xl sm:w-64"
                        aria-label="Filter lokasi"
                    >
                        <span class="truncate">{lokasiLabel}</span>
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all" label="Semua lokasi" />
                        {#each lokasiOptions as option (option.value)}
                            <SelectItem value={option.value} label={option.label} />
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
                                aria-label="Filter rentang tanggal perubahan"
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

    <div
        class="hidden overflow-hidden rounded-2xl border bg-card shadow-xs lg:block"
    >
        <Table class="table-fixed">
            <TableHeader>
                <TableRow>
                    <TableHead class="w-[22%] px-3 whitespace-normal">
                        Perangkat
                    </TableHead>
                    <TableHead class="w-[18%] px-3 whitespace-normal">
                        Serial / Kode
                    </TableHead>
                    <TableHead class="w-[15%] px-3 whitespace-normal">
                        Lokasi / BAST
                    </TableHead>
                    <TableHead class="w-[15%] px-3 whitespace-normal">
                        Jenis
                    </TableHead>
                    <TableHead class="w-[30%] px-3 whitespace-normal">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 uppercase"
                            onclick={toggleSort}
                        >
                            Perubahan
                            {#if sortDir === "asc"}
                                <ArrowUp class="size-3.5" />
                            {:else}
                                <ArrowDown class="size-3.5" />
                            {/if}
                        </button>
                    </TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {#each logs.data as row (row.id)}
                    <TableRow>
                        <TableCell class="px-3 whitespace-normal">
                            <div class="flex items-center gap-3">
                                <CategoryIcon
                                    icon={row.kategori_icon}
                                    tipe="non_consumable"
                                />
                                <div class="min-w-0">
                                    <div
                                        class="leading-snug font-semibold [overflow-wrap:anywhere]"
                                    >
                                        {row.barang_nama}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {row.kategori_nama ?? "-"}
                                    </div>
                                </div>
                            </div>
                        </TableCell>
                        <TableCell class="px-3 whitespace-normal">
                            <div
                                class="font-mono text-xs font-semibold [overflow-wrap:anywhere]"
                            >
                                SN: {row.serial ?? "-"}
                            </div>
                            <div
                                class="font-mono text-[11px] text-muted-foreground [overflow-wrap:anywhere]"
                            >
                                Kode: {row.kode}
                            </div>
                        </TableCell>
                        <TableCell
                            class="px-3 whitespace-normal [overflow-wrap:anywhere]"
                        >
                            <div
                                class="truncate font-medium"
                                title={row.lokasi_nama ?? row.lokasi}
                            >
                                {row.lokasi}
                            </div>
                            <div class="text-xs">{@render bastLink(row)}</div>
                        </TableCell>
                        <TableCell class="px-3 whitespace-normal">
                            <div class="flex flex-col items-start gap-1">
                                {@render jenisBadge(row)}
                                {#if row.dihapus}
                                    {@render dihapusBadge()}
                                {/if}
                            </div>
                        </TableCell>
                        <TableCell class="px-3 whitespace-normal">
                            <div class="mb-1 text-xs text-muted-foreground">
                                {fmtDateTime(row.waktu)}
                            </div>
                            {@render rincian(row)}
                        </TableCell>
                    </TableRow>
                {:else}
                    <TableRow>
                        <TableCell
                            colspan={5}
                            class="py-10 text-center text-muted-foreground"
                        >
                            {emptyText}
                        </TableCell>
                    </TableRow>
                {/each}
            </TableBody>
        </Table>
    </div>

    <div class="space-y-3 lg:hidden">
        {#each logs.data as row (row.id)}
            <div class="rounded-2xl border bg-card p-3 shadow-xs">
                <button
                    type="button"
                    class="w-full text-left"
                    aria-expanded={expandedId === row.id}
                    onclick={() =>
                        (expandedId = expandedId === row.id ? null : row.id)}
                >
                    <p
                        class="text-sm leading-snug font-semibold [overflow-wrap:anywhere]"
                    >
                        {row.barang_nama}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {row.kategori_nama ?? "-"}
                    </p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        {@render jenisBadge(row)}
                        {#if row.dihapus}
                            {@render dihapusBadge()}
                        {/if}
                    </div>
                </button>

                {#if expandedId === row.id}
                    <dl class="mt-3 grid gap-2.5 border-t pt-3 text-xs">
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">Serial Number</dt>
                            <dd class="font-mono font-medium break-all">
                                {row.serial ?? "-"}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">Kode Barang</dt>
                            <dd class="font-mono font-medium break-all">
                                {row.kode}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">Lokasi / BAST</dt>
                            <dd class="font-medium [overflow-wrap:anywhere]">
                                {row.lokasi_nama ?? row.lokasi}<br />
                                {@render bastLink(row)}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">Perubahan</dt>
                            <dd>
                                <div class="mb-1 text-muted-foreground">
                                    {fmtDateTime(row.waktu)}
                                </div>
                                {@render rincian(row)}
                            </dd>
                        </div>
                    </dl>
                {/if}
            </div>
        {:else}
            <p
                class="rounded-2xl border bg-card py-10 text-center text-sm text-muted-foreground"
            >
                {emptyText}
            </p>
        {/each}
    </div>

    <DataPagination total={logs.total} bind:page bind:perPage />
</div>
