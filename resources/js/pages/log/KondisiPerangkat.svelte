<script module lang="ts">
    import { index } from "@/routes/log/kondisi_perangkat";

    export const layout = {
        breadcrumbs: [
            {
                title: "Kondisi Perangkat",
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { router } from "@inertiajs/svelte";
    import { parseDate } from "@internationalized/date";
    import ArrowDown from "@lucide/svelte/icons/arrow-down";
    import ArrowUp from "@lucide/svelte/icons/arrow-up";
    import CalendarIcon from "@lucide/svelte/icons/calendar";
    import Ellipsis from "@lucide/svelte/icons/ellipsis";
    import Funnel from "@lucide/svelte/icons/funnel";
    import History from "@lucide/svelte/icons/history";
    import RefreshCw from "@lucide/svelte/icons/refresh-cw";
    import Search from "@lucide/svelte/icons/search";
    import type { DateRange } from "bits-ui";
    import { untrack } from "svelte";
    import AppHead from "@/components/AppHead.svelte";
    import CategoryIcon from "@/components/CategoryIcon.svelte";
    import DataPagination from "@/components/DataPagination.svelte";
    import GudangKondisiDialog from "@/components/GudangKondisiDialog.svelte";
    import KondisiBadge from "@/components/KondisiBadge.svelte";
    import KondisiRiwayatDialog from "@/components/KondisiRiwayatDialog.svelte";
    import ScanButton from "@/components/ScanButton.svelte";
    import { Button } from "@/components/ui/button";
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuItem,
        DropdownMenuTrigger,
    } from "@/components/ui/dropdown-menu";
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

    type SortKey = "nama" | "kondisi" | "terakhir";
    type Peristiwa = {
        id: number;
        tanggal_perubahan: string;
        dari: string | null;
        ke: string;
        lokasi: string;
        lokasi_nama: string | null;
        oleh: string | null;
        catatan: string | null;
    };
    type Row = {
        id: number;
        nama: string;
        kode: string;
        serial: string | null;
        kategori_nama: string | null;
        kategori_icon: string | null;
        dihapus: boolean;
        kondisi_id: number;
        kondisi_nama: string;
        lokasi: string;
        lokasi_nama: string | null;
        terakhir: Peristiwa | null;
        can_ubah_kondisi: boolean;
    };
    type KondisiOption = { id: number; kondisi: string };
    type LokasiOption = { value: string; label: string };

    let {
        perangkats,
        totalAll,
        filters,
        kondisiOptions,
        ubahKondisiOptions,
        lokasiOptions,
    }: {
        perangkats: {
            data: Row[];
            total: number;
            current_page: number;
            per_page: number;
        };
        totalAll: number;
        filters: {
            q: string;
            kondisi: string;
            pernah: string;
            lokasi: string;
            dari: string;
            sampai: string;
            sort: SortKey;
            dir: "asc" | "desc";
        };
        kondisiOptions: KondisiOption[];
        ubahKondisiOptions: KondisiOption[];
        lokasiOptions: LokasiOption[];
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
    function fmtDateTime(value: string) {
        const [date, time = "00:00:00"] = value.split(" ");
        const [y, m, d] = date.split("-").map(Number);
        const [hh, mm] = time.split(":").map(Number);

        return dateTimeFormat.format(new Date(y, m - 1, d, hh, mm));
    }

    /* ---------- list: everything is done on the server, the URL holds the state ---------- */
    let search = $state(filters.q);
    let kondisiFilter = $state(filters.kondisi || "all");
    let pernahFilter = $state(filters.pernah || "all");
    let lokasiFilter = $state(filters.lokasi || "all");
    let dari = $state(filters.dari);
    let sampai = $state(filters.sampai);
    let range = $state<DateRange>({
        start: filters.dari ? parseDate(filters.dari) : undefined,
        end: filters.sampai ? parseDate(filters.sampai) : undefined,
    });
    let rangeOpen = $state(false);
    let sortKey = $state<SortKey>(filters.sort);
    let sortDir = $state<"asc" | "desc">(filters.dir);
    let page = $state(perangkats.current_page);
    let perPage = $state(perangkats.per_page);
    let filtersOpen = $state(
        filters.kondisi !== "" ||
            filters.pernah !== "" ||
            filters.lokasi !== "" ||
            filters.dari !== "" ||
            filters.sampai !== "",
    );
    let expandedId = $state<number | null>(null);

    const hasRange = $derived(dari !== "" || sampai !== "");
    const activeFilterCount = $derived(
        [
            kondisiFilter !== "all",
            pernahFilter !== "all",
            lokasiFilter !== "all",
            hasRange,
        ].filter(Boolean).length,
    );
    const hasActiveFilters = $derived(
        activeFilterCount > 0 || search.trim() !== "",
    );

    function apply() {
        const params: Record<string, string | number> = {};

        if (search.trim() !== "") params.q = search.trim();
        if (kondisiFilter !== "all") params.kondisi = kondisiFilter;
        if (pernahFilter !== "all") params.pernah = pernahFilter;
        if (lokasiFilter !== "all") params.lokasi = lokasiFilter;
        if (dari !== "") params.dari = dari;
        if (sampai !== "") params.sampai = sampai;
        if (sortKey !== "terakhir" || sortDir !== "desc") {
            params.sort = sortKey;
            params.dir = sortDir;
        }
        if (page > 1) params.page = page;
        if (perPage !== 10) params.per_page = perPage;

        router.get(index().url, params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ["perangkats", "filters", "lokasiOptions", "totalAll"],
        });
    }

    // Page or page size changed (DataPagination binds both): load it.
    $effect(() => {
        if (
            page !== perangkats.current_page ||
            perPage !== perangkats.per_page
        ) {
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
        kondisiFilter = "all";
        pernahFilter = "all";
        lokasiFilter = "all";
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
            sortDir = key === "terakhir" ? "desc" : "asc";
        }
        changed();
    }

    const kondisiLabel = $derived(
        kondisiFilter === "all"
            ? "Semua kondisi"
            : (kondisiOptions.find((o) => String(o.id) === kondisiFilter)
                  ?.kondisi ?? "Semua kondisi"),
    );
    const pernahLabel = $derived(
        pernahFilter === "all"
            ? "Pernah menjadi: semua"
            : `Pernah menjadi ${
                  kondisiOptions.find((o) => String(o.id) === pernahFilter)
                      ?.kondisi ?? ""
              }`,
    );
    const lokasiLabel = $derived(
        lokasiFilter === "all"
            ? "Semua lokasi"
            : (lokasiOptions.find((o) => o.value === lokasiFilter)?.label ??
                  "Semua lokasi"),
    );
    const rangeLabel = $derived.by(() => {
        if (!hasRange) return "Semua tanggal";
        if (dari !== "" && dari === sampai) return fmtDate(dari);

        return `${dari ? fmtDate(dari) : "…"} – ${sampai ? fmtDate(sampai) : "…"}`;
    });

    const emptyText = $derived(
        hasActiveFilters
            ? "Tidak ada perangkat yang cocok."
            : "Belum ada riwayat kondisi perangkat.",
    );

    /* ---------- Riwayat ---------- */
    let riwayatOpen = $state(false);
    let riwayatTarget = $state<Row | null>(null);

    function openRiwayat(row: Row) {
        riwayatTarget = row;
        riwayatOpen = true;
    }

    /* ---------- Ubah Kondisi (only devices in the gudang) ---------- */
    let kondisiOpen = $state(false);
    let kondisiTarget = $state<Row | null>(null);

    function openKondisi(row: Row) {
        kondisiTarget = row;
        kondisiOpen = true;
    }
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

{#snippet dihapusBadge()}
    <span
        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap text-muted-foreground"
    >
        Dihapus
    </span>
{/snippet}

{#snippet perubahan(p: Peristiwa)}
    <div class="flex flex-wrap items-center gap-1.5">
        {#if p.dari === null}
            <span class="text-xs text-muted-foreground">Perangkat baru</span>
        {:else}
            <KondisiBadge nama={p.dari} />
            <span class="text-xs text-muted-foreground" aria-hidden="true">
                →
            </span>
        {/if}
        <KondisiBadge nama={p.ke} />
    </div>
{/snippet}

{#snippet rowActions(row: Row)}
    <DropdownMenu>
        <DropdownMenuTrigger>
            {#snippet child({ props })}
                <Button
                    {...props}
                    variant="ghost"
                    size="icon"
                    aria-label="Aksi untuk {row.nama}"
                >
                    <Ellipsis />
                </Button>
            {/snippet}
        </DropdownMenuTrigger>
        <DropdownMenuContent
            align="end"
            class="w-max max-w-[220px] min-w-0 p-2"
        >
            <DropdownMenuItem
                class="gap-2.5 rounded-lg px-3 py-2"
                onSelect={() => openRiwayat(row)}
            >
                <History />
                Riwayat
            </DropdownMenuItem>
            {#if row.can_ubah_kondisi}
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    onSelect={() => openKondisi(row)}
                >
                    <RefreshCw />
                    Ubah Kondisi
                </DropdownMenuItem>
            {/if}
        </DropdownMenuContent>
    </DropdownMenu>
{/snippet}

<AppHead title="Kondisi Perangkat" />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">
                Kondisi Perangkat
            </h1>
            <p class="text-sm text-muted-foreground">
                Riwayat kondisi semua perangkat, termasuk yang Rusak Total,
                hilang, atau sudah dihapus. Satu baris per perangkat dengan
                kondisi terkininya.
            </p>
        </div>
        <span
            class="inline-flex shrink-0 items-center rounded-xl border bg-muted px-3 py-1.5 text-xs font-semibold text-muted-foreground"
        >
            {totalAll} perangkat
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
                    placeholder="Cari perangkat, SN, kode, kategori…"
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
                aria-controls="kondisi-filter-drawer"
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
                id="kondisi-filter-drawer"
                class="mt-3 flex flex-col items-stretch gap-2.5 border-t pt-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-end"
            >
                <Select
                    type="single"
                    value={kondisiFilter}
                    onValueChange={(v) => {
                        kondisiFilter = v;
                        changed();
                    }}
                >
                    <SelectTrigger
                        size="sm"
                        class="w-full text-xs font-semibold data-[size=sm]:h-8 data-[size=sm]:rounded-xl sm:w-44"
                        aria-label="Filter kondisi terkini"
                    >
                        {kondisiLabel}
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all" label="Semua kondisi" />
                        {#each kondisiOptions as option (option.id)}
                            <SelectItem
                                value={String(option.id)}
                                label={option.kondisi}
                            />
                        {/each}
                    </SelectContent>
                </Select>

                <Select
                    type="single"
                    value={pernahFilter}
                    onValueChange={(v) => {
                        pernahFilter = v;
                        changed();
                    }}
                >
                    <SelectTrigger
                        size="sm"
                        class="w-full text-xs font-semibold data-[size=sm]:h-8 data-[size=sm]:rounded-xl sm:w-52"
                        aria-label="Filter pernah menjadi"
                    >
                        {pernahLabel}
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all" label="Pernah menjadi: semua" />
                        {#each kondisiOptions as option (option.id)}
                            <SelectItem
                                value={String(option.id)}
                                label={option.kondisi}
                            />
                        {/each}
                    </SelectContent>
                </Select>

                <Select
                    type="single"
                    value={lokasiFilter}
                    onValueChange={(v) => {
                        lokasiFilter = v;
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

                <p class="w-full text-xs text-muted-foreground sm:text-right">
                    Rentang tanggal dan "Pernah menjadi" dinilai bersama:
                    perangkat yang berubah (menjadi kondisi tersebut) pada
                    rentang tanggal ini, apa pun kondisinya sekarang.
                </p>
            </div>
        {/if}
    </div>

    <!-- Desktop table -->
    <div
        class="hidden overflow-hidden rounded-2xl border bg-card shadow-xs lg:block"
    >
        <Table class="table-fixed">
            <TableHeader>
                <TableRow>
                    <TableHead class="w-[24%] px-3 whitespace-normal">
                        {@render sortLabel("Perangkat", "nama")}
                    </TableHead>
                    <TableHead class="w-[18%] px-3 whitespace-normal">
                        Serial / Kode
                    </TableHead>
                    <TableHead class="w-[12%] px-3 whitespace-normal">
                        Lokasi
                    </TableHead>
                    <TableHead class="w-[14%] px-3 whitespace-normal">
                        {@render sortLabel("Kondisi", "kondisi")}
                    </TableHead>
                    <TableHead class="w-[26%] px-3 whitespace-normal">
                        {@render sortLabel("Perubahan Terakhir", "terakhir")}
                    </TableHead>
                    <TableHead class="w-16 px-3 text-right">
                        <span class="sr-only">Aksi</span>
                    </TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {#each perangkats.data as row (row.id)}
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
                                        {row.nama}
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
                        <TableCell class="px-3 whitespace-normal">
                            <div
                                class="truncate font-medium"
                                title={row.lokasi_nama ?? row.lokasi}
                            >
                                {row.lokasi}
                            </div>
                        </TableCell>
                        <TableCell class="px-3 whitespace-normal">
                            <div class="flex flex-col items-start gap-1">
                                <KondisiBadge nama={row.kondisi_nama} />
                                {#if row.dihapus}
                                    {@render dihapusBadge()}
                                {/if}
                            </div>
                        </TableCell>
                        <TableCell class="px-3 whitespace-normal">
                            {#if row.terakhir}
                                <div class="text-xs text-muted-foreground">
                                    {fmtDateTime(row.terakhir.tanggal_perubahan)}
                                </div>
                                <div class="mt-1">
                                    {@render perubahan(row.terakhir)}
                                </div>
                                {#if row.terakhir.oleh}
                                    <div
                                        class="mt-1 text-xs text-muted-foreground"
                                    >
                                        oleh {row.terakhir.oleh}
                                    </div>
                                {/if}
                                {#if row.terakhir.catatan}
                                    <div
                                        class="mt-1 line-clamp-2 text-xs [overflow-wrap:anywhere]"
                                        title={row.terakhir.catatan}
                                    >
                                        {row.terakhir.catatan}
                                    </div>
                                {/if}
                            {:else}
                                -
                            {/if}
                        </TableCell>
                        <TableCell class="px-3 text-right">
                            {@render rowActions(row)}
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
    <div class="space-y-3 lg:hidden">
        {#each perangkats.data as row (row.id)}
            <div class="rounded-2xl border bg-card p-3 shadow-xs">
                <div class="flex items-start gap-2">
                    <button
                        type="button"
                        class="flex min-w-0 flex-1 items-start gap-3 text-left"
                        aria-expanded={expandedId === row.id}
                        onclick={() =>
                            (expandedId =
                                expandedId === row.id ? null : row.id)}
                    >
                        <div class="min-w-0 flex-1">
                            <p
                                class="text-sm leading-snug font-semibold [overflow-wrap:anywhere]"
                            >
                                {row.nama}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {row.kategori_nama ?? "-"}
                            </p>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <KondisiBadge nama={row.kondisi_nama} />
                                {#if row.dihapus}
                                    {@render dihapusBadge()}
                                {/if}
                            </div>
                        </div>
                    </button>
                    {@render rowActions(row)}
                </div>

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
                            <dt class="text-muted-foreground">Lokasi</dt>
                            <dd class="font-medium [overflow-wrap:anywhere]">
                                {row.lokasi_nama ?? row.lokasi}
                            </dd>
                        </div>
                        {#if row.terakhir}
                            <div class="flex flex-col gap-1">
                                <dt class="text-muted-foreground">
                                    Perubahan Terakhir
                                </dt>
                                <dd class="space-y-1">
                                    <div class="text-muted-foreground">
                                        {fmtDateTime(
                                            row.terakhir.tanggal_perubahan,
                                        )}
                                        {#if row.terakhir.oleh}
                                            · oleh {row.terakhir.oleh}
                                        {/if}
                                    </div>
                                    {@render perubahan(row.terakhir)}
                                    {#if row.terakhir.catatan}
                                        <div
                                            class="font-medium whitespace-pre-line [overflow-wrap:anywhere]"
                                        >
                                            {row.terakhir.catatan}
                                        </div>
                                    {/if}
                                </dd>
                            </div>
                        {/if}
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

    <DataPagination total={perangkats.total} bind:page bind:perPage />
</div>

<KondisiRiwayatDialog bind:open={riwayatOpen} barang={riwayatTarget} />

<GudangKondisiDialog
    bind:open={kondisiOpen}
    barang={kondisiTarget}
    kondisiOptions={ubahKondisiOptions}
/>
