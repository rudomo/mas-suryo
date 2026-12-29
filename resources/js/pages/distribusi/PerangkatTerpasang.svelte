<script module lang="ts">
    import { index } from "@/routes/distribusi/terpasang";

    export const layout = {
        breadcrumbs: [
            {
                title: "Perangkat Terpasang",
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
    import Plus from "@lucide/svelte/icons/plus";
    import { untrack } from "svelte";
    import AppHead from "@/components/AppHead.svelte";
    import CategoryIcon from "@/components/CategoryIcon.svelte";
    import DataPagination from "@/components/DataPagination.svelte";
    import KondisiBadge from "@/components/KondisiBadge.svelte";
    import PasangDialog, {
        type PasangOptions,
    } from "@/components/PasangDialog.svelte";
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
    import {
        index as bastIndex,
        show as bastShow,
    } from "@/routes/distribusi/bast";
    import { can } from "@/lib/can";
    import { isValidSerial } from "@/lib/kodeScan";
    import Tarik from "@lucide/svelte/icons/corner-up-left";
    import PackageCheck from "@lucide/svelte/icons/package-check";
    import PackageX from "@lucide/svelte/icons/package-x";
    import Pencil from "@lucide/svelte/icons/pencil";
    import RefreshCw from "@lucide/svelte/icons/refresh-cw";
    import Trash2 from "@lucide/svelte/icons/trash-2";
    import TerpasangEditDialog from "@/components/TerpasangEditDialog.svelte";
    import TerpasangHapusDialog from "@/components/TerpasangHapusDialog.svelte";
    import TerpasangHilangDialog from "@/components/TerpasangHilangDialog.svelte";
    import TerpasangKondisiDialog from "@/components/TerpasangKondisiDialog.svelte";
    import TerpasangTarikDialog from "@/components/TerpasangTarikDialog.svelte";
    import TerpasangTemukanDialog from "@/components/TerpasangTemukanDialog.svelte";

    type SortKey = "nama" | "pd" | "pic" | "kondisi" | "tanggal";
    type Stay = {
        id: number;
        barang_id: number;
        nama: string;
        serial: string | null;
        kode: string;
        kategori_nama: string;
        kategori_icon: string | null;
        kondisi_id: number;
        kondisi_nama: string;
        perangkat_daerah_id: number;
        perangkat_daerah_nama: string;
        perangkat_daerah_kode: string | null;
        lokasi_penempatan: string;
        koordinat: string | null;
        catatan: string | null;
        pic_nama: string;
        pic_telp: string | null;
        tanggal_serah: string | null;
        bast_id: number;
        nomor_bast: string;
        status: "draft" | "terunggah" | "selesai" | "kadaluarsa";
        bast_ada_berkas: boolean;
        bisa_dihapus: boolean;
        bisa_ditarik: boolean;
        jumlah_item_bast: number;
        bisa_dilaporkan_hilang: boolean;
        bisa_ubah_kondisi: boolean;
        // True while its penyerahan BAST, a penarikan BAST or a kehilangan letter is not Selesai yet.
        bast_belum_selesai: boolean;
        // Set while the device is on a penarikan BAST that is not Selesai yet.
        penarikan: {
            bast_id: number;
            nomor_bast: string;
            ada_berkas: boolean;
            jumlah_item: number;
        } | null;
        // Set while the device is lost on a kehilangan letter that is not Selesai yet.
        hilang: {
            id: number;
            kondisi_sebelum_id: number;
            nomor_surat: string | null;
            surat_ada_berkas: boolean;
            jumlah_item_surat: number;
        } | null;
    };
    type KategoriOption = { id: number; nama: string; icon: string | null };
    type KondisiOption = { id: number; kondisi: string };
    type PdOption = { id: number; nama: string };

    let {
        stays,
        filters,
        kategoriOptions,
        kondisiOptions,
        pdOptions,
        pasangOptions = null,
        bastInfo = null,
        suratInfo = null,
        stayInfo = null,
    }: {
        stays: {
            data: Stay[];
            total: number;
            current_page: number;
            per_page: number;
        };
        filters: {
            q: string;
            kategori: string;
            kondisi: string;
            pd: string;
            bast: string;
            surat: string;
            stay: string;
            sort: SortKey;
            dir: "asc" | "desc";
        };
        kategoriOptions: KategoriOption[];
        kondisiOptions: KondisiOption[];
        pdOptions: PdOption[];
        pasangOptions?: PasangOptions | null;
        bastInfo?: { id: number; nomor_bast: string } | null;
        /** nomor_bast is null while the letter has no number yet. */
        suratInfo?: { id: number; nomor_bast: string | null } | null;
        /** Set when the list shows one installed device only. */
        stayInfo?: { id: number; nama: string; kode: string } | null;
    } = $props();

    const canPasang = $derived(
        can("distribusi.create") && pasangOptions !== null,
    );
    let pasangOpen = $state(false);

    // Row actions: "Lihat BAST", "Edit", "Ubah Kondisi", "Tarik", "Hilang" / "Ditemukan" and "Hapus".
    const canViewBast = $derived(can("bast.view"));
    const canUpdate = $derived(can("distribusi.update"));
    const canTarik = $derived(can("distribusi.create"));
    const canDelete = $derived(can("distribusi.delete"));
    const canHilang = $derived(can("hilang.record"));
    const hasRowActions = $derived(
        canViewBast || canUpdate || canTarik || canHilang || canDelete,
    );

    let editOpen = $state(false);
    let editTarget = $state<Stay | null>(null);
    let kondisiOpen = $state(false);
    let kondisiTarget = $state<Stay | null>(null);
    let tarikOpen = $state(false);
    let tarikTarget = $state<Stay | null>(null);
    let hapusOpen = $state(false);
    let hapusTarget = $state<Stay | null>(null);
    let hilangOpen = $state(false);
    let hilangTarget = $state<Stay | null>(null);
    let temukanOpen = $state(false);
    let temukanTarget = $state<Stay | null>(null);

    /* ---------- list: everything is done on the server, the URL holds the state ---------- */
    let search = $state(filters.q);
    let kategoriFilter = $state(filters.kategori || "all");
    let kondisiFilter = $state(filters.kondisi || "all");
    let pdFilter = $state(filters.pd || "all");
    let sortKey = $state<SortKey>(filters.sort);
    let sortDir = $state<"asc" | "desc">(filters.dir);
    let page = $state(stays.current_page);
    let perPage = $state(stays.per_page);
    let filtersOpen = $state(false);
    let expandedId = $state<number | null>(null);

    const activeFilterCount = $derived(
        [kategoriFilter, kondisiFilter, pdFilter].filter((v) => v !== "all")
            .length,
    );
    const hasActiveFilters = $derived(
        activeFilterCount > 0 || search.trim() !== "",
    );

    function apply() {
        const params: Record<string, string | number> = {};

        if (search.trim() !== "") params.q = search.trim();
        if (kategoriFilter !== "all") params.kategori = kategoriFilter;
        if (kondisiFilter !== "all") params.kondisi = kondisiFilter;
        if (pdFilter !== "all") params.pd = pdFilter;
        // Keep the narrowing to one BAST, kehilangan letter or device while searching, sorting or paging.
        if (filters.bast !== "") params.bast = filters.bast;
        if (filters.surat !== "") params.surat = filters.surat;
        if (filters.stay !== "") params.stay = filters.stay;
        if (sortKey !== "nama" || sortDir !== "asc") {
            params.sort = sortKey;
            params.dir = sortDir;
        }
        if (page > 1) params.page = page;
        if (perPage !== 10) params.per_page = perPage;

        router.get(index().url, params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ["stays", "filters"],
        });
    }

    // Page or page size changed (DataPagination binds both): load it.
    $effect(() => {
        if (page !== stays.current_page || perPage !== stays.per_page) {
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
        kategoriFilter = "all";
        kondisiFilter = "all";
        pdFilter = "all";
        changed();
    }

    function toggleSort(key: SortKey) {
        if (sortKey === key) {
            sortDir = sortDir === "asc" ? "desc" : "asc";
        } else {
            sortKey = key;
            sortDir = "asc";
        }
        changed();
    }

    const kategoriLabel = $derived(
        kategoriFilter === "all"
            ? "Semua kategori"
            : (kategoriOptions.find((o) => String(o.id) === kategoriFilter)
                  ?.nama ?? "Semua kategori"),
    );
    const kondisiLabel = $derived(
        kondisiFilter === "all"
            ? "Semua kondisi"
            : (kondisiOptions.find((o) => String(o.id) === kondisiFilter)
                  ?.kondisi ?? "Semua kondisi"),
    );
    const pdLabel = $derived(
        pdFilter === "all"
            ? "Semua perangkat daerah"
            : (pdOptions.find((o) => String(o.id) === pdFilter)?.nama ??
                  "Semua perangkat daerah"),
    );

    const emptyText = $derived(
        hasActiveFilters
            ? "Tidak ada perangkat yang cocok."
            : "Belum ada perangkat yang terpasang di perangkat daerah.",
    );

    /* ---------- helpers ---------- */
    const dateFormat = new Intl.DateTimeFormat("id-ID", {
        dateStyle: "medium",
    });

    function formatTanggal(iso: string | null): string {
        return iso ? dateFormat.format(new Date(iso)) : "-";
    }
</script>

{#snippet rowActions(row: Stay)}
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
            {#if canViewBast}
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    onSelect={() =>
                        router.visit(bastIndex({ query: { q: row.kode } }).url)}
                >
                    <Eye />
                    Lihat BAST
                </DropdownMenuItem>
                <!-- {#if row.penarikan}
                    <DropdownMenuItem
                        class="gap-2.5 rounded-lg px-3 py-2"
                        onSelect={() =>
                            router.visit(bastShow(row.penarikan!.bast_id).url)}
                    >
                        <Eye />
                        Lihat BAST Penarikan
                    </DropdownMenuItem>
                {/if} -->
            {/if}
            <!-- ------------------------------------- -->
            {#if canUpdate}
                {#if !row.hilang}
                    <DropdownMenuItem
                        class="gap-2.5 rounded-lg px-3 py-2"
                        onSelect={() => {
                            editTarget = row;
                            editOpen = true;
                        }}
                    >
                        <Pencil />
                        Edit
                    </DropdownMenuItem>
                {/if}
                {#if row.bisa_ubah_kondisi}
                    <DropdownMenuItem
                        class="gap-2.5 rounded-lg px-3 py-2"
                        onSelect={() => {
                            kondisiTarget = row;
                            kondisiOpen = true;
                        }}
                    >
                        <RefreshCw />
                        Ubah Kondisi
                    </DropdownMenuItem>
                {/if}
            {/if}
            {#if canTarik && row.bisa_ditarik}
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    onSelect={() => {
                        tarikTarget = row;
                        tarikOpen = true;
                    }}
                >
                    <Tarik />
                    Tarik
                </DropdownMenuItem>
            {/if}
            {#if canHilang}
                {#if row.hilang}
                    <DropdownMenuItem
                        class="gap-2.5 rounded-lg px-3 py-2"
                        onSelect={() => {
                            temukanTarget = row;
                            temukanOpen = true;
                        }}
                    >
                        <PackageCheck />
                        Ditemukan
                    </DropdownMenuItem>
                {:else if row.bisa_dilaporkan_hilang}
                    <DropdownMenuItem
                        class="gap-2.5 rounded-lg px-3 py-2"
                        onSelect={() => {
                            hilangTarget = row;
                            hilangOpen = true;
                        }}
                    >
                        <PackageX />
                        Hilang
                    </DropdownMenuItem>
                {/if}
            {/if}
            {#if canDelete && row.bisa_dihapus}
                <DropdownMenuItem
                    variant="destructive"
                    class="gap-2.5 rounded-lg px-3 py-2"
                    onSelect={() => {
                        hapusTarget = row;
                        hapusOpen = true;
                    }}
                >
                    <Trash2 />
                    Hapus
                </DropdownMenuItem>
            {/if}
        </DropdownMenuContent>
    </DropdownMenu>
{/snippet}

<TerpasangEditDialog bind:open={editOpen} stay={editTarget} />
<TerpasangKondisiDialog
    bind:open={kondisiOpen}
    stay={kondisiTarget}
    {kondisiOptions}
/>
<TerpasangTarikDialog bind:open={tarikOpen} stay={tarikTarget} />
<TerpasangHapusDialog bind:open={hapusOpen} stay={hapusTarget} />
<TerpasangHilangDialog bind:open={hilangOpen} stay={hilangTarget} />
<TerpasangTemukanDialog
    bind:open={temukanOpen}
    stay={temukanTarget}
    {kondisiOptions}
/>

{#snippet penarikanBadge()}
    <span
        class="mt-1 inline-flex items-center rounded-full bg-amber-100 px-2 py-1 text-[10px] leading-none font-semibold text-amber-800 dark:bg-amber-500/15 dark:text-amber-300"
    >
        Dalam penarikan
    </span>
{/snippet}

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

<AppHead title="Perangkat Terpasang" />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">
                Perangkat Terpasang
            </h1>
            <p class="text-sm text-muted-foreground">
                Perangkat yang sedang berada di perangkat daerah.
            </p>
        </div>
        {#if canPasang && pasangOptions}
            <Button
                onclick={() => (pasangOpen = true)}
                data-test="pasang-button"
            >
                <Plus />
                Pasang
            </Button>
            <PasangDialog bind:open={pasangOpen} options={pasangOptions} />
        {/if}
    </div>
    {#if bastInfo}
        <div
            class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border bg-card px-4 py-3 text-sm shadow-xs"
        >
            <p class="min-w-0">
                Perangkat pada BAST
                <span class="font-mono font-semibold break-all">
                    {bastInfo.nomor_bast}
                </span>
                <span class="text-muted-foreground">
                    · hanya yang masih terpasang.
                </span>
            </p>
            <Button
                type="button"
                variant="outline"
                size="sm"
                onclick={() => router.get(index().url)}
            >
                Tampilkan semua
            </Button>
        </div>
    {/if}
    {#if suratInfo}
        <div
            class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border bg-card px-4 py-3 text-sm shadow-xs"
        >
            <p class="min-w-0">
                Perangkat pada surat kehilangan
                {#if suratInfo.nomor_bast}
                    <span class="font-mono font-semibold break-all">
                        {suratInfo.nomor_bast}
                    </span>
                {:else}
                    <span class="font-semibold italic">Belum bernomor</span>
                {/if}
                <span class="text-muted-foreground">
                    · hanya yang masih terpasang.
                </span>
            </p>
            <Button
                type="button"
                variant="outline"
                size="sm"
                onclick={() => router.get(index().url)}
            >
                Tampilkan semua
            </Button>
        </div>
    {/if}
    {#if stayInfo}
        <div
            class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border bg-card px-4 py-3 text-sm shadow-xs"
        >
            <p class="min-w-0">
                Hanya perangkat
                <span class="font-semibold">{stayInfo.nama}</span>
                <span class="font-mono break-all">· {stayInfo.kode}</span>
            </p>
            <Button
                type="button"
                variant="outline"
                size="sm"
                onclick={() => router.get(index().url)}
            >
                Tampilkan semua
            </Button>
        </div>
    {/if}
    <div class="rounded-2xl border bg-card p-3.5 shadow-xs sm:p-4">
        <div class="flex items-center justify-end gap-2.5">
            <div class="relative max-w-full flex-1 sm:w-96 sm:flex-initial">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    type="search"
                    placeholder="Cari perangkat, SN, kode, PD, PIC…"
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
                aria-controls="terpasang-filter-drawer"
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
                id="terpasang-filter-drawer"
                class="mt-3 flex flex-col items-stretch gap-2.5 border-t pt-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-end"
            >
                <Select
                    type="single"
                    value={kategoriFilter}
                    onValueChange={(v) => {
                        kategoriFilter = v;
                        changed();
                    }}
                >
                    <SelectTrigger
                        size="sm"
                        class="w-full text-xs font-semibold data-[size=sm]:h-8 data-[size=sm]:rounded-xl sm:w-44"
                        aria-label="Filter kategori"
                    >
                        {kategoriLabel}
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all" label="Semua kategori" />
                        {#each kategoriOptions as option (option.id)}
                            <SelectItem
                                value={String(option.id)}
                                label={option.nama}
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
                    value={kondisiFilter}
                    onValueChange={(v) => {
                        kondisiFilter = v;
                        changed();
                    }}
                >
                    <SelectTrigger
                        size="sm"
                        class="w-full text-xs font-semibold data-[size=sm]:h-8 data-[size=sm]:rounded-xl sm:w-44"
                        aria-label="Filter kondisi"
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
                        {@render sortLabel("Perangkat", "nama")}
                    </TableHead>
                    <TableHead class="px-3 whitespace-normal">
                        {@render sortLabel("PD & Lokasi", "pd")}
                    </TableHead>
                    <TableHead class="w-[22%] px-3 whitespace-normal">
                        Serial / Kode
                    </TableHead>
                    <TableHead class="w-[10%] px-3 whitespace-normal">
                        {@render sortLabel("Kondisi", "kondisi")}
                    </TableHead>
                    <TableHead class="w-[12%] px-3 whitespace-normal">
                        {@render sortLabel("Tanggal", "tanggal")}
                    </TableHead>
                    {#if hasRowActions}
                        <TableHead class="w-16 px-3 text-right">
                            <span class="sr-only">Aksi</span>
                        </TableHead>
                    {/if}
                </TableRow>
            </TableHeader>
            <TableBody>
                {#each stays.data as row (row.id)}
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
                                        {row.kategori_nama}
                                    </div>
                                </div>
                            </div>
                        </TableCell>
                        <TableCell class="px-3 whitespace-normal">
                            <div
                                class="truncate leading-snug font-medium"
                                title={row.perangkat_daerah_nama}
                            >
                                {row.perangkat_daerah_kode}
                            </div>
                            <div
                                class="text-xs text-muted-foreground [overflow-wrap:anywhere]"
                            >
                                {row.lokasi_penempatan}
                            </div>
                        </TableCell>
                        <TableCell class="px-3 whitespace-normal">
                            {#if row.serial}
                                <div
                                    class="font-mono text-xs font-semibold [overflow-wrap:anywhere]"
                                >
                                    {row.serial}
                                </div>
                            {/if}
                            <div
                                class="font-mono text-[11px] text-muted-foreground [overflow-wrap:anywhere]"
                            >
                                {row.kode}
                            </div>
                        </TableCell>
                        <TableCell class="px-3 whitespace-normal">
                            <KondisiBadge
                                nama={row.kondisi_nama}
                                class="whitespace-normal"
                            />
                            {#if row.penarikan}
                                {@render penarikanBadge()}
                            {/if}
                        </TableCell>
                        <TableCell class="px-3 whitespace-normal">
                            {formatTanggal(row.tanggal_serah)}
                            {#if row.bast_belum_selesai}
                                <br />
                                <span class="text-xs text-muted-foreground">
                                    BAST belum selesai
                                </span>
                            {/if}
                        </TableCell>
                        {#if hasRowActions}
                            <TableCell class="px-3 text-right">
                                {@render rowActions(row)}
                            </TableCell>
                        {/if}
                    </TableRow>
                {:else}
                    <TableRow>
                        <TableCell
                            colspan={hasRowActions ? 6 : 5}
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
        {#each stays.data as row (row.id)}
            <div class="rounded-2xl border bg-card p-3 shadow-xs">
                <div class="flex items-start gap-1">
                    <button
                        type="button"
                        class="flex min-w-0 flex-1 items-start gap-3 text-left"
                        aria-expanded={expandedId === row.id}
                        onclick={() =>
                            (expandedId =
                                expandedId === row.id ? null : row.id)}
                    >
                        <div class="min-w-0 flex-1">
                            <KondisiBadge
                                nama={row.kondisi_nama}
                                class="ml-auto mb-2"
                            />
                            {#if row.penarikan}
                                {@render penarikanBadge()}
                            {/if}

                            <p class="text-sm leading-snug font-semibold">
                                {row.nama}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {row.kategori_nama}
                            </p>

                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <p class="mt-2 text-xs font-medium">
                                    {row.perangkat_daerah_kode}
                                </p>
                            </div>
                        </div>
                    </button>
                    {#if hasRowActions}
                        <div class="-mt-1 -mr-1 shrink-0">
                            {@render rowActions(row)}
                        </div>
                    {/if}
                </div>

                {#if expandedId === row.id}
                    <dl class="mt-3 grid gap-2.5 border-t pt-3 text-xs">
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">
                                Perangkat Daerah
                            </dt>
                            <dd class="font-mono font-medium break-all">
                                {row.perangkat_daerah_nama}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">
                                Lokasi Instalasi
                            </dt>
                            <dd class="font-mono font-medium break-all">
                                {row.lokasi_penempatan}
                            </dd>
                        </div>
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
                            <dt class="text-muted-foreground">Tanggal</dt>
                            <dd class="font-medium">
                                {formatTanggal(row.tanggal_serah)}
                                {#if row.bast_belum_selesai}
                                    <span
                                        class="block text-xs font-normal text-muted-foreground"
                                    >
                                        BAST belum selesai
                                    </span>
                                {/if}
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

    <DataPagination total={stays.total} bind:page bind:perPage />
</div>
