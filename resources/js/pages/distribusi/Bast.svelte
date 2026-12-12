<script module lang="ts">
    import { index, show } from "@/routes/distribusi/bast";

    export const layout = {
        breadcrumbs: [
            {
                title: "BAST",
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
    import Eye from "@lucide/svelte/icons/eye";
    import Funnel from "@lucide/svelte/icons/funnel";
    import Search from "@lucide/svelte/icons/search";
    import { untrack } from "svelte";
    import AppHead from "@/components/AppHead.svelte";
    import DataPagination from "@/components/DataPagination.svelte";
    import StatusBastBadge from "@/components/StatusBastBadge.svelte";
    import TipeBastBadge from "@/components/TipeBastBadge.svelte";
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
    import Pencil from "@lucide/svelte/icons/pencil";
    import Upload from "@lucide/svelte/icons/upload";
    import RefreshCw from "@lucide/svelte/icons/refresh-cw";
    import Trash2 from "@lucide/svelte/icons/trash-2";
    import BastBerkasUploadDialog from "@/components/BastBerkasUploadDialog.svelte";
    import BastEditDialog from "@/components/BastEditDialog.svelte";
    import BastHapusDialog from "@/components/BastHapusDialog.svelte";
    import Package from "@lucide/svelte/icons/package";
    import { index as terpasangIndex } from "@/routes/distribusi/terpasang";
    import { index as hilangLogIndex } from "@/routes/log/perangkat_hilang";
    import { can } from "@/lib/can";
    import FileText from "@lucide/svelte/icons/file-down";
    import BastSuratController from "@/actions/App/Http/Controllers/Distribusi/BastSuratController";
    import BastPdfController from "@/actions/App/Http/Controllers/Distribusi/BastPdfController";

    type SortKey = "tanggal" | "tipe" | "pd" | "pic" | "status";
    type TipeKey = "penyerahan" | "penarikan" | "kehilangan";
    type BastRow = {
        id: number;
        /** Null while a kehilangan letter has no number yet. */
        nomor_bast: string | null;
        tanggal: string | null;
        tipe: TipeKey;
        tipe_label: string;
        status: "draft" | "terunggah" | "selesai" | "kadaluarsa";
        status_label: string;
        bisa_diubah: boolean;
        bisa_dihapus: boolean;
        ada_berkas: boolean;
        perangkat_daerah_nama: string;
        perangkat_daerah_kode: string | null;
        pic_nama: string;
        pic_telp: string | null;
        jumlah_barang: number;
    };
    type ValueOption = { value: string; label: string };
    type PdOption = { id: number; nama: string };

    const ALASAN_KADALUARSA = "BAST sudah kadaluarsa";

    /** Text for dialogs and aria labels: the number, or a plain name while the letter has none. */
    function sebutan(row: BastRow): string {
        return row.nomor_bast ?? "Surat kehilangan (belum bernomor)";
    }

    function kadaluarsa(row: BastRow): boolean {
        return row.status === "kadaluarsa";
    }

    /** "Lihat Barang" is only for penyerahan and kehilangan, and never for a Kadaluarsa BAST. */
    function barangDisabled(row: BastRow): boolean {
        return row.tipe === "penarikan" || kadaluarsa(row);
    }

    function lihatBarang(row: BastRow) {
        if (row.tipe === "penyerahan") {
            router.visit(terpasangIndex({ query: { bast: row.id } }).url);

            return;
        }

        if (row.tipe === "kehilangan") {
            // Not finished yet: the devices are still installed. Finished: they live in the Log.
            if (row.status === "selesai" && row.nomor_bast) {
                router.visit(
                    hilangLogIndex({ query: { q: row.nomor_bast } }).url,
                );
            } else {
                router.visit(terpasangIndex({ query: { surat: row.id } }).url);
            }
        }
    }

    /* ---------- edit / hapus draft ---------- */
    const canUpdate = $derived(can("bast.update"));
    const canDelete = $derived(can("bast.delete_draft"));
    const canReupload = $derived(can("bast.reupload"));
    const canPrint = $derived(can("bast.print"));
    let editOpen = $state(false);
    let editId = $state<number | null>(null);
    let hapusOpen = $state(false);
    let hapusTarget = $state<{
        id: number;
        nomor_bast: string;
        ada_berkas: boolean;
        tipe: TipeKey;
    } | null>(null);

    /* ---------- upload berkas (hanya unggahan pertama; selebihnya di halaman detail) ---------- */
    let uploadOpen = $state(false);
    let uploadTarget = $state<{
        id: number;
        /** Null while a kehilangan letter has no number yet. */
        nomor_bast: string | null;
        tipe: TipeKey;
    } | null>(null);

    function tampilUnggah(row: BastRow): boolean {
        return row.status === "draft" ? canUpdate : canUpdate || canReupload;
    }

    let {
        basts,
        filters,
        tipeOptions,
        statusOptions,
        pdOptions,
    }: {
        basts: {
            data: BastRow[];
            total: number;
            current_page: number;
            per_page: number;
        };
        filters: {
            q: string;
            tipe: string;
            pd: string;
            status: string;
            sort: SortKey;
            dir: "asc" | "desc";
        };
        tipeOptions: ValueOption[];
        statusOptions: ValueOption[];
        pdOptions: PdOption[];
    } = $props();

    /* ---------- list: everything is done on the server, the URL holds the state ---------- */
    let search = $state(filters.q);
    let tipeFilter = $state(filters.tipe || "all");
    let pdFilter = $state(filters.pd || "all");
    let statusFilter = $state(filters.status || "all");
    let sortKey = $state<SortKey>(filters.sort);
    let sortDir = $state<"asc" | "desc">(filters.dir);
    let page = $state(basts.current_page);
    let perPage = $state(basts.per_page);
    let filtersOpen = $state(false);

    //----++++
    let expandedId = $state<number | null>(null);
    //----++++
    const activeFilterCount = $derived(
        [tipeFilter, pdFilter, statusFilter].filter((v) => v !== "all").length,
    );
    const hasActiveFilters = $derived(
        activeFilterCount > 0 || search.trim() !== "",
    );

    function apply() {
        const params: Record<string, string | number> = {};

        if (search.trim() !== "") params.q = search.trim();
        if (tipeFilter !== "all") params.tipe = tipeFilter;
        if (pdFilter !== "all") params.pd = pdFilter;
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
            only: ["basts", "filters"],
        });
    }

    // Page or page size changed (DataPagination binds both): load it.
    $effect(() => {
        if (page !== basts.current_page || perPage !== basts.per_page) {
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
        tipeFilter = "all";
        pdFilter = "all";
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

    const tipeLabel = $derived(
        tipeFilter === "all"
            ? "Semua jenis"
            : (tipeOptions.find((o) => o.value === tipeFilter)?.label ??
                  "Semua jenis"),
    );
    const pdLabel = $derived(
        pdFilter === "all"
            ? "Semua perangkat daerah"
            : (pdOptions.find((o) => String(o.id) === pdFilter)?.nama ??
                  "Semua perangkat daerah"),
    );
    const statusLabel = $derived(
        statusFilter === "all"
            ? "Semua status"
            : (statusOptions.find((o) => o.value === statusFilter)?.label ??
                  "Semua status"),
    );

    const emptyText = $derived(
        hasActiveFilters ? "Tidak ada BAST yang cocok." : "Belum ada BAST.",
    );

    /* ---------- helpers ---------- */
    const dateFormat = new Intl.DateTimeFormat("id-ID", {
        dateStyle: "medium",
    });

    function formatTanggal(iso: string | null): string {
        return iso ? dateFormat.format(new Date(iso)) : "-";
    }

    /** Digits for wa.me: strips spaces, dashes and +; a leading 0 becomes 62. Null when too short. */
    function waNumber(telp: string | null): string | null {
        if (!telp) {
            return null;
        }

        let digits = telp.replace(/\D/g, "");

        if (digits.startsWith("0")) {
            digits = "62" + digits.slice(1);
        }

        return digits.length >= 8 ? digits : null;
    }
</script>

{#snippet alasanKadaluarsa(row: BastRow)}
    {#if kadaluarsa(row)}
        <span class="text-xs font-normal text-muted-foreground">
            {ALASAN_KADALUARSA}
        </span>
    {/if}
{/snippet}

{#snippet nomorBast(row: BastRow, extra: string)}
    {#if row.nomor_bast}
        <span class="font-mono text-xs font-semibold {extra}">
            {row.nomor_bast}
        </span>
    {:else}
        <span class="text-xs font-semibold text-muted-foreground italic">
            Belum bernomor
        </span>
    {/if}
{/snippet}

{#snippet rowActions(row: BastRow)}
    <DropdownMenu>
        <DropdownMenuTrigger>
            {#snippet child({ props })}
                <Button
                    {...props}
                    variant="ghost"
                    size="icon"
                    aria-label="Aksi untuk {sebutan(row)}"
                >
                    <Ellipsis />
                </Button>
            {/snippet}
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="min-w-44 p-2">
            <DropdownMenuItem
                class="gap-2.5 rounded-lg px-3 py-2"
                onSelect={() => router.visit(show(row.id).url)}
            >
                <Eye />
                Lihat Detail
            </DropdownMenuItem>
            {#if can("distribusi.view") && !barangDisabled(row)}
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    disabled={barangDisabled(row)}
                    onSelect={() => lihatBarang(row)}
                >
                    <Package />
                    <div class="flex flex-col">
                        <span>Lihat Barang</span>
                        <!-- {@render alasanKadaluarsa(row)} -->
                    </div>
                </DropdownMenuItem>
            {/if}
            {#if canPrint && row.tipe === "kehilangan"}
                <DropdownMenuItem class="gap-2.5 rounded-lg px-3 py-2">
                    {#snippet child({ props })}
                        <a
                            {...props}
                            href={BastSuratController.kehilangan.url(row.id)}
                        >
                            <FileText />
                            Unduh Surat
                        </a>
                    {/snippet}
                </DropdownMenuItem>
            {/if}
            {#if canPrint && row.tipe !== "kehilangan"}
                <DropdownMenuItem class="gap-2.5 rounded-lg px-3 py-2">
                    {#snippet child({ props })}
                        <a
                            {...props}
                            href={BastPdfController.show.url(row.id)}
                            target="_blank"
                            rel="noopener"
                        >
                            <FileText />
                            Cetak PDF
                        </a>
                    {/snippet}
                </DropdownMenuItem>
            {/if}
            {#if tampilUnggah(row)}
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    onSelect={() => {
                        // Only the first upload happens here; replacing a file is done on the detail page.
                        if (row.status === "draft") {
                            uploadTarget = {
                                id: row.id,
                                nomor_bast: row.nomor_bast,
                                tipe: row.tipe,
                            };
                            uploadOpen = true;
                        } else {
                            router.visit(show(row.id).url);
                        }
                    }}
                >
                    {#if row.status === "draft"}
                        <Upload />
                        Upload Berkas
                    {:else}
                        <RefreshCw />
                        Ganti Berkas
                    {/if}
                </DropdownMenuItem>
            {/if}
            {#if canUpdate && row.bisa_diubah && !kadaluarsa(row)}
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    disabled={!row.bisa_diubah || kadaluarsa(row)}
                    onSelect={() => {
                        editId = row.id;
                        editOpen = true;
                    }}
                >
                    <Pencil />
                    <div class="flex flex-col">
                        <span>Edit</span>
                        <!-- {@render alasanKadaluarsa(row)} -->
                    </div>
                </DropdownMenuItem>
            {/if}
            {#if canDelete}
                <DropdownMenuItem
                    variant="destructive"
                    class="gap-2.5 rounded-lg px-3 py-2"
                    disabled={!row.bisa_dihapus || kadaluarsa(row)}
                    onSelect={() => {
                        hapusTarget = {
                            id: row.id,
                            nomor_bast: sebutan(row),
                            ada_berkas: row.ada_berkas,
                            tipe: row.tipe,
                        };
                        hapusOpen = true;
                    }}
                >
                    <Trash2 />
                    <div class="flex flex-col">
                        <span>Hapus</span>
                        <!-- {@render alasanKadaluarsa(row)} -->
                    </div>
                </DropdownMenuItem>
            {/if}
        </DropdownMenuContent>
    </DropdownMenu>
{/snippet}

{#snippet sortLabel(label: string, key: SortKey)}
    <button
        type="button"
        class="inline-flex items-center gap-1 text-left uppercase"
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

{#snippet phone(telp: string | null)}
    {@const wa = waNumber(telp)}
    {#if wa}
        <a
            href="https://wa.me/{wa}"
            target="_blank"
            rel="noopener noreferrer"
            class="font-mono hover:underline"
            aria-label="Buka WhatsApp {telp}"
        >
            {telp}
        </a>
    {:else}
        <span class="font-mono">{telp ?? "-"}</span>
    {/if}
{/snippet}

<AppHead title="BAST" />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div>
        <h1 class="text-xl font-semibold tracking-tight">BAST</h1>
        <p class="text-sm text-muted-foreground">
            Berita Acara Serah Terima perangkat.
        </p>
    </div>

    <div class="rounded-2xl border bg-card p-3.5 shadow-xs sm:p-4">
        <div class="flex items-center justify-end gap-2.5">
            <div class="relative max-w-full flex-1 sm:w-96 sm:flex-initial">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    type="search"
                    placeholder="Cari nomor BAST, PD, PIC, perangkat, SN, kode…"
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
                aria-controls="bast-filter-drawer"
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
                id="bast-filter-drawer"
                class="mt-3 flex flex-col items-stretch gap-2.5 border-t pt-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-end"
            >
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
                        class="w-full text-xs font-semibold data-[size=sm]:h-8 data-[size=sm]:rounded-xl sm:w-44"
                        aria-label="Filter jenis"
                    >
                        {tipeLabel}
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all" label="Semua jenis" />
                        {#each tipeOptions as option (option.value)}
                            <SelectItem
                                value={option.value}
                                label={option.label}
                            />
                        {/each}
                    </SelectContent>
                </Select>

                <Select
                    type="single"
                    value={pdFilter}
                    onValueChange={(v) => {
                        pdFilter = v;
                        changed();
                    }}
                >
                    <SelectTrigger
                        size="sm"
                        class="w-full text-xs font-semibold data-[size=sm]:h-8 data-[size=sm]:rounded-xl sm:w-56"
                        aria-label="Filter perangkat daerah"
                    >
                        <span class="truncate">{pdLabel}</span>
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            value="all"
                            label="Semua perangkat daerah"
                        />
                        {#each pdOptions as option (option.id)}
                            <SelectItem
                                value={String(option.id)}
                                label={option.nama}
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
                        class="w-full text-xs font-semibold data-[size=sm]:h-8 data-[size=sm]:rounded-xl sm:w-48"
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
                    <TableHead class="w-[26%] px-3 whitespace-normal">
                        {@render sortLabel("Nomor & Tanggal", "tanggal")}
                    </TableHead>
                    <TableHead class="w-[13%] px-3 whitespace-normal">
                        {@render sortLabel("Jenis", "tipe")}
                    </TableHead>
                    <TableHead class="w-[14%] px-3 whitespace-normal">
                        {@render sortLabel("Status", "status")}
                    </TableHead>
                    <TableHead class="w-[14%] px-3 whitespace-normal">
                        {@render sortLabel("PD", "pd")}
                    </TableHead>
                    <TableHead class="w-[21%] px-3 whitespace-normal">
                        {@render sortLabel("PIC", "pic")}
                    </TableHead>
                    <TableHead class="w-[12%] px-3 whitespace-normal">
                        Perangkat
                    </TableHead>
                    <TableHead class="w-16 px-3 text-right">
                        <span class="sr-only">Aksi</span>
                    </TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {#each basts.data as row (row.id)}
                    <TableRow>
                        <TableCell class="px-3 whitespace-normal">
                            <div>
                                {@render nomorBast(
                                    row,
                                    "[overflow-wrap:anywhere]",
                                )}
                            </div>
                            <div class="text-xs text-muted-foreground">
                                {formatTanggal(row.tanggal)}
                            </div>
                        </TableCell>
                        <TableCell class="px-3 whitespace-normal">
                            <TipeBastBadge
                                tipe={row.tipe}
                                label={row.tipe_label}
                                class="whitespace-normal"
                            />
                        </TableCell>
                        <TableCell class="px-3 whitespace-normal">
                            <StatusBastBadge
                                status={row.status}
                                label={row.status_label}
                                class="whitespace-normal"
                            />
                        </TableCell>
                        <TableCell class="px-3 whitespace-normal">
                            <div
                                class="truncate leading-snug font-medium"
                                title={row.perangkat_daerah_nama}
                            >
                                {row.perangkat_daerah_kode ||
                                    row.perangkat_daerah_nama}
                            </div>
                        </TableCell>
                        <TableCell class="px-3 whitespace-normal">
                            <div
                                class="leading-snug font-medium [overflow-wrap:anywhere]"
                            >
                                {row.pic_nama}
                            </div>
                            <div class="text-xs">
                                {@render phone(row.pic_telp)}
                            </div>
                        </TableCell>
                        <TableCell class="px-3 whitespace-normal">
                            <div class="text-xs font-semibold">
                                {row.jumlah_barang} perangkat
                            </div>
                        </TableCell>
                        <TableCell class="px-3 text-right">
                            {@render rowActions(row)}
                        </TableCell>
                    </TableRow>
                {:else}
                    <TableRow>
                        <TableCell
                            colspan={7}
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
        {#each basts.data as row (row.id)}
            <div class="rounded-2xl border bg-card p-3 shadow-xs">
                <div class="flex items-start gap-1">
                    <button
                        type="button"
                        class="flex min-w-0 flex-1 flex-col items-start text-left"
                        aria-expanded={expandedId === row.id}
                        onclick={() =>
                            (expandedId =
                                expandedId === row.id ? null : row.id)}
                    >
                        <div class="flex flex-wrap items-center gap-2">
                            <TipeBastBadge
                                tipe={row.tipe}
                                label={row.tipe_label}
                            />
                            <StatusBastBadge
                                status={row.status}
                                label={row.status_label}
                            />
                        </div>
                        <p class="mt-2">
                            {@render nomorBast(row, "break-all")}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {formatTanggal(row.tanggal)}
                        </p>
                        <p
                            class="mt-2 w-full truncate text-sm leading-snug font-semibold"
                            title={row.perangkat_daerah_nama}
                        >
                            {row.perangkat_daerah_nama}
                        </p>
                        <p class="text-muted-foreground text-xs">
                            {row.perangkat_daerah_kode}
                        </p>
                    </button>
                    <div class="-mt-1 -mr-1 shrink-0">
                        {@render rowActions(row)}
                    </div>
                </div>

                {#if expandedId === row.id}
                    <dl class="mt-3 grid gap-2.5 border-t pt-3 text-xs">
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">PIC</dt>
                            <dd class="font-medium">{row.pic_nama}</dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">No. WhatsApp</dt>
                            <dd class="font-medium">
                                {@render phone(row.pic_telp)}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">
                                Jumlah Perangkat
                            </dt>
                            <dd class="font-medium">
                                {row.jumlah_barang} perangkat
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
    <DataPagination total={basts.total} bind:page bind:perPage />
    <BastEditDialog bind:open={editOpen} bastId={editId} />
    <BastHapusDialog bind:open={hapusOpen} bast={hapusTarget} />
    {#if uploadTarget}
        <BastBerkasUploadDialog
            bind:open={uploadOpen}
            bast={{
                ...uploadTarget,
                status: "draft",
                bukan_baik: [],
                file: null,
            }}
        />
    {/if}
</div>
