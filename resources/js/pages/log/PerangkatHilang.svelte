<script module lang="ts">
    import { index } from "@/routes/log/perangkat_hilang";

    export const layout = {
        breadcrumbs: [
            {
                title: "Barang Hilang",
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { router } from "@inertiajs/svelte";
    import ArrowDown from "@lucide/svelte/icons/arrow-down";
    import ArrowUp from "@lucide/svelte/icons/arrow-up";
    import Ellipsis from "@lucide/svelte/icons/ellipsis";
    import Funnel from "@lucide/svelte/icons/funnel";
    import PackageCheck from "@lucide/svelte/icons/package-check";
    import Search from "@lucide/svelte/icons/search";
    import { untrack } from "svelte";
    import AppHead from "@/components/AppHead.svelte";
    import DataPagination from "@/components/DataPagination.svelte";
    import HilangStatusBadge from "@/components/HilangStatusBadge.svelte";
    import PerangkatHilangTemukanDialog from "@/components/PerangkatHilangTemukanDialog.svelte";
    import { Button } from "@/components/ui/button";
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuItem,
        DropdownMenuTrigger,
    } from "@/components/ui/dropdown-menu";
    import { Input } from "@/components/ui/input";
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
    import { can } from "@/lib/can";

    type SortKey = "tanggal" | "barang" | "di" | "status";
    type Row = {
        id: number;
        barang_nama: string;
        barang_kode: string | null;
        barang_serial: string | null;
        kategori_nama: string | null;
        perangkat_daerah_id: number | null;
        hilang_di: string;
        hilang_di_nama: string | null;
        tanggal_hilang: string;
        lokasi: string | null;
        kronologi: string | null;
        bast_id: number | null;
        nomor_surat: string | null;
        ditemukan: boolean;
        ditemukan_at: string | null;
        kondisi_ditemukan: string | null;
        catatan_ditemukan: string | null;
        ditemukan_oleh: string | null;
        kondisi_sebelum_id: number;
        bisa_ditemukan: boolean;
    };
    type DiOption = { value: string; label: string };
    type KondisiOption = { id: number; kondisi: string };

    let {
        hilangs,
        totalAll,
        filters,
        diOptions,
        kondisiOptions,
    }: {
        hilangs: {
            data: Row[];
            total: number;
            current_page: number;
            per_page: number;
        };
        totalAll: number;
        filters: {
            q: string;
            di: string;
            status: string;
            sort: SortKey;
            dir: "asc" | "desc";
        };
        diOptions: DiOption[];
        kondisiOptions: KondisiOption[];
    } = $props();

    const statusOptions = [
        { value: "hilang", label: "Hilang" },
        { value: "ditemukan", label: "Ditemukan" },
    ];

    const canUpdate = $derived(can("hilang.update"));

    const dateFormat = new Intl.DateTimeFormat("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric",
    });

    function fmtDate(iso: string | null) {
        if (!iso) return "-";

        const [y, m, d] = iso.split("-").map(Number);

        return dateFormat.format(new Date(y, m - 1, d));
    }

    /* ---------- list: everything is done on the server, the URL holds the state ---------- */
    let search = $state(filters.q);
    let diFilter = $state(filters.di || "all");
    let statusFilter = $state(filters.status || "all");
    let sortKey = $state<SortKey>(filters.sort);
    let sortDir = $state<"asc" | "desc">(filters.dir);
    let page = $state(hilangs.current_page);
    let perPage = $state(hilangs.per_page);
    let filtersOpen = $state(filters.di !== "" || filters.status !== "");

    const activeFilterCount = $derived(
        [diFilter !== "all", statusFilter !== "all"].filter(Boolean).length,
    );
    const hasActiveFilters = $derived(
        activeFilterCount > 0 || search.trim() !== "",
    );

    function apply() {
        const params: Record<string, string | number> = {};

        if (search.trim() !== "") params.q = search.trim();
        if (diFilter !== "all") params.di = diFilter;
        if (statusFilter !== "all") params.status = statusFilter;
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
            only: ["hilangs", "filters", "diOptions", "totalAll"],
        });
    }

    // Page or page size changed (DataPagination binds both): load it.
    $effect(() => {
        if (page !== hilangs.current_page || perPage !== hilangs.per_page) {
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

    function resetFilters() {
        clearTimeout(searchTimer);
        search = "";
        diFilter = "all";
        statusFilter = "all";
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

    const diLabel = $derived(
        diFilter === "all"
            ? "Semua lokasi"
            : (diOptions.find((o) => o.value === diFilter)?.label ??
                  "Semua lokasi"),
    );
    const statusLabel = $derived(
        statusFilter === "all"
            ? "Semua status"
            : (statusOptions.find((o) => o.value === statusFilter)?.label ??
                  "Semua status"),
    );

    const emptyText = $derived(
        hasActiveFilters
            ? "Tidak ada catatan yang cocok."
            : "Belum ada perangkat hilang.",
    );

    /* ---------- Tandai Ditemukan (admin) ---------- */
    let temukanOpen = $state(false);
    let temukanTarget = $state<Row | null>(null);

    function openTemukan(row: Row) {
        temukanTarget = row;
        temukanOpen = true;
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

{#snippet rowActions(row: Row)}
    {#if row.bisa_ditemukan}
        <DropdownMenu>
            <DropdownMenuTrigger>
                {#snippet child({ props })}
                    <Button
                        {...props}
                        variant="ghost"
                        size="icon"
                        aria-label="Aksi untuk {row.barang_nama}"
                    >
                        <Ellipsis />
                    </Button>
                {/snippet}
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" class="min-w-44 p-2">
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    onSelect={() => openTemukan(row)}
                >
                    <PackageCheck />
                    Tandai Ditemukan
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    {/if}
{/snippet}

{#snippet statusInfo(row: Row)}
    <div class="flex flex-col items-start gap-1">
        <HilangStatusBadge ditemukan={row.ditemukan} />
        {#if row.ditemukan}
            <div class="text-xs text-muted-foreground">
                {fmtDate(row.ditemukan_at)}
                {#if row.kondisi_ditemukan}
                    · {row.kondisi_ditemukan}
                {/if}
            </div>
            {#if row.catatan_ditemukan}
                <div
                    class="line-clamp-2 text-xs text-muted-foreground [overflow-wrap:anywhere]"
                    title={row.catatan_ditemukan}
                >
                    {row.catatan_ditemukan}
                </div>
            {/if}
        {/if}
    </div>
{/snippet}

<AppHead title="Barang Hilang" />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Barang Hilang</h1>
            <p class="text-sm text-muted-foreground">
                Perangkat yang hilang dari gudang atau dari perangkat daerah
                (surat kehilangan sudah selesai), beserta status penemuannya.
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
                    placeholder="Cari perangkat, kode, lokasi, kronologi, nomor surat…"
                    class="h-8 pl-9 text-xs md:text-xs"
                    bind:value={search}
                    oninput={onSearchInput}
                />
            </div>

            <Button
                type="button"
                variant="outline"
                class="shrink-0 max-sm:px-2.5"
                aria-label="Filter"
                aria-expanded={filtersOpen}
                aria-controls="hilang-filter-drawer"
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
                id="hilang-filter-drawer"
                class="mt-3 flex flex-col items-stretch gap-2.5 border-t pt-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-end"
            >
                <Select
                    type="single"
                    value={diFilter}
                    onValueChange={(v) => {
                        diFilter = v;
                        changed();
                    }}
                >
                    <SelectTrigger
                        size="sm"
                        class="w-full text-xs font-semibold data-[size=sm]:h-8 data-[size=sm]:rounded-xl sm:w-64"
                        aria-label="Filter hilang di"
                    >
                        <span class="truncate">{diLabel}</span>
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all" label="Semua lokasi" />
                        {#each diOptions as option (option.value)}
                            <SelectItem
                                value={option.value}
                                label={option.label}
                            />
                        {/each}
                    </SelectContent>
                </Select>

                <Select
                    type="single"
                    value={statusFilter}
                    onValueChange={(v) => {
                        statusFilter = v;
                        changed();
                    }}
                >
                    <SelectTrigger
                        size="sm"
                        class="w-full text-xs font-semibold data-[size=sm]:h-8 data-[size=sm]:rounded-xl sm:w-44"
                        aria-label="Filter status"
                    >
                        {statusLabel}
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all" label="Semua status" />
                        {#each statusOptions as option (option.value)}
                            <SelectItem
                                value={option.value}
                                label={option.label}
                            />
                        {/each}
                    </SelectContent>
                </Select>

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
        class="hidden overflow-hidden rounded-2xl border bg-card shadow-xs lg:block"
    >
        <Table class="table-fixed">
            <TableHeader>
                <TableRow>
                    <TableHead class="w-[22%] px-3 whitespace-normal">
                        {@render sortLabel("Perangkat", "barang")}
                    </TableHead>
                    <TableHead class="w-[11%] px-3 whitespace-normal">
                        {@render sortLabel("Hilang di", "di")}
                    </TableHead>
                    <TableHead class="w-[11%] px-3 whitespace-normal">
                        {@render sortLabel("Tgl Hilang", "tanggal")}
                    </TableHead>
                    <TableHead class="w-[24%] px-3 whitespace-normal">
                        Lokasi & Kronologi
                    </TableHead>
                    <TableHead class="w-[13%] px-3 whitespace-normal">
                        No. Surat
                    </TableHead>
                    <TableHead class="w-[19%] px-3 whitespace-normal">
                        {@render sortLabel("Status", "status")}
                    </TableHead>
                    {#if canUpdate}
                        <TableHead class="w-16 px-3 text-right">
                            <span class="sr-only">Aksi</span>
                        </TableHead>
                    {/if}
                </TableRow>
            </TableHeader>
            <TableBody>
                {#each hilangs.data as row (row.id)}
                    <TableRow>
                        <TableCell class="px-3 whitespace-normal">
                            <div
                                class="leading-snug font-semibold [overflow-wrap:anywhere]"
                            >
                                {row.barang_nama}
                            </div>
                            {#if row.barang_kode}
                                <div
                                    class="font-mono text-xs text-muted-foreground [overflow-wrap:anywhere]"
                                >
                                    {row.barang_kode}
                                </div>
                            {/if}
                            {#if row.barang_serial}
                                <div
                                    class="text-xs text-muted-foreground [overflow-wrap:anywhere]"
                                >
                                    SN {row.barang_serial}
                                </div>
                            {/if}
                            {#if row.kategori_nama}
                                <div class="text-xs text-muted-foreground">
                                    {row.kategori_nama}
                                </div>
                            {/if}
                        </TableCell>
                        <TableCell class="px-3 whitespace-normal">
                            <div
                                class="truncate font-medium"
                                title={row.hilang_di_nama ?? row.hilang_di}
                            >
                                {row.hilang_di}
                            </div>
                        </TableCell>
                        <TableCell class="px-3 whitespace-normal">
                            {fmtDate(row.tanggal_hilang)}
                        </TableCell>
                        <TableCell class="px-3 whitespace-normal">
                            <div class="leading-snug [overflow-wrap:anywhere]">
                                {row.lokasi ?? "-"}
                            </div>
                            {#if row.kronologi}
                                <div
                                    class="line-clamp-3 text-xs text-muted-foreground [overflow-wrap:anywhere]"
                                    title={row.kronologi}
                                >
                                    {row.kronologi}
                                </div>
                            {/if}
                        </TableCell>
                        <TableCell
                            class="px-3 font-mono text-xs whitespace-normal [overflow-wrap:anywhere]"
                        >
                            {row.nomor_surat ?? "-"}
                        </TableCell>
                        <TableCell class="px-3 whitespace-normal">
                            {@render statusInfo(row)}
                        </TableCell>
                        {#if canUpdate}
                            <TableCell class="px-3 text-right">
                                {@render rowActions(row)}
                            </TableCell>
                        {/if}
                    </TableRow>
                {:else}
                    <TableRow>
                        <TableCell
                            colspan={canUpdate ? 7 : 6}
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
        {#each hilangs.data as row (row.id)}
            <div class="rounded-2xl border bg-card p-3 shadow-xs">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p
                            class="text-sm leading-snug font-semibold [overflow-wrap:anywhere]"
                        >
                            {row.barang_nama}
                        </p>
                        {#if row.barang_kode}
                            <p
                                class="font-mono text-xs text-muted-foreground [overflow-wrap:anywhere]"
                            >
                                {row.barang_kode}
                            </p>
                        {/if}
                        {#if row.kategori_nama}
                            <p class="text-xs text-muted-foreground">
                                {row.kategori_nama}
                            </p>
                        {/if}
                    </div>
                    {#if canUpdate}
                        <div class="-mt-1 -mr-1 shrink-0">
                            {@render rowActions(row)}
                        </div>
                    {/if}
                </div>

                <div class="mt-2">
                    {@render statusInfo(row)}
                </div>

                <dl class="mt-3 grid gap-2.5 border-t pt-3 text-xs">
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-muted-foreground">Hilang di</dt>
                        <dd class="font-medium [overflow-wrap:anywhere]">
                            {row.hilang_di_nama ?? row.hilang_di}
                        </dd>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-muted-foreground">Tanggal Hilang</dt>
                        <dd class="font-medium">
                            {fmtDate(row.tanggal_hilang)}
                        </dd>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-muted-foreground">Lokasi</dt>
                        <dd class="font-medium [overflow-wrap:anywhere]">
                            {row.lokasi ?? "-"}
                        </dd>
                    </div>
                    {#if row.kronologi}
                        <div class="flex flex-col gap-0.5">
                            <dt class="text-muted-foreground">Kronologi</dt>
                            <dd class="font-medium [overflow-wrap:anywhere]">
                                {row.kronologi}
                            </dd>
                        </div>
                    {/if}
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-muted-foreground">No. Surat</dt>
                        <dd
                            class="font-mono font-medium [overflow-wrap:anywhere]"
                        >
                            {row.nomor_surat ?? "-"}
                        </dd>
                    </div>
                </dl>
            </div>
        {:else}
            <p
                class="rounded-2xl border bg-card py-10 text-center text-sm text-muted-foreground"
            >
                {emptyText}
            </p>
        {/each}
    </div>

    <DataPagination total={hilangs.total} bind:page bind:perPage />
</div>

<PerangkatHilangTemukanDialog
    bind:open={temukanOpen}
    row={temukanTarget}
    {kondisiOptions}
/>
