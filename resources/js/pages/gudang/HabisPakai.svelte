<script module lang="ts">
    import { index } from "@/routes/gudang/habis_pakai";

    export const layout = {
        breadcrumbs: [
            {
                title: "Barang Habis Pakai",
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Form, router } from "@inertiajs/svelte";
    import ArrowDown from "@lucide/svelte/icons/arrow-down";
    import ArrowUp from "@lucide/svelte/icons/arrow-up";
    import Ellipsis from "@lucide/svelte/icons/ellipsis";
    import Funnel from "@lucide/svelte/icons/funnel";
    import Minus from "@lucide/svelte/icons/minus";
    import Pencil from "@lucide/svelte/icons/pencil";
    import Plus from "@lucide/svelte/icons/plus";
    import Search from "@lucide/svelte/icons/search";
    import SlidersHorizontal from "@lucide/svelte/icons/sliders-horizontal";
    import Trash from "@lucide/svelte/icons/trash";
    import { untrack } from "svelte";
    import HabisPakaiController from "@/actions/App/Http/Controllers/Gudang/HabisPakaiController";
    import AppHead from "@/components/AppHead.svelte";
    import CategoryIcon from "@/components/CategoryIcon.svelte";
    import CreatableCombobox from "@/components/CreatableCombobox.svelte";
    import DataPagination from "@/components/DataPagination.svelte";
    import InputError from "@/components/InputError.svelte";
    import StokStatusBadge from "@/components/StokStatusBadge.svelte";
    import { Button } from "@/components/ui/button";
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogHeader,
        DialogTitle,
    } from "@/components/ui/dialog";
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuItem,
        DropdownMenuSeparator,
        DropdownMenuTrigger,
    } from "@/components/ui/dropdown-menu";
    import { Input } from "@/components/ui/input";
    import { Label } from "@/components/ui/label";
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
    import { Textarea } from "@/components/ui/textarea";
    import { can } from "@/lib/can";
    import { findByScan, isValidSerial } from "@/lib/kodeScan";

    // shotcut to log
    import History from "@lucide/svelte/icons/history";
    import { index as logIndex } from "@/routes/log/stok_mutasi";

    import KodeInput from "@/components/KodeInput.svelte";
    import ScanButton from "@/components/ScanButton.svelte";

    type SortKey = "nama" | "jumlah" | "minimal" | "lokasi" | "status";
    type StokMode = "masuk" | "keluar" | "koreksi";
    type Row = {
        id: number;
        kode: string | null;
        nama: string;
        satuan: string;
        jumlah: number;
        minimal: number;
        lokasi_simpan: string | null;
        kategori_barang_id: number;
        kategori_nama: string;
        kategori_icon: string | null;
        status: "Aman" | "Menipis" | "Habis";
        can_delete: boolean;
    };

    type KategoriOption = { id: number; nama: string; icon: string | null };

    let {
        barangs,
        filters,
        kategoriOptions,
        lokasiOptions,
        satuanOptions,
    }: {
        barangs: {
            data: Row[];
            total: number;
            current_page: number;
            per_page: number;
        };
        filters: {
            q: string;
            kategori: string;
            status: string;
            lokasi: string;
            sort: SortKey;
            dir: "asc" | "desc";
        };
        kategoriOptions: KategoriOption[];
        lokasiOptions: string[];
        satuanOptions: string[];
    } = $props();

    const statusOptions = [
        { value: "aman", label: "Aman" },
        { value: "menipis", label: "Menipis" },
        { value: "habis", label: "Habis" },
    ];

    const numberFormat = new Intl.NumberFormat("id-ID", {
        maximumFractionDigits: 2,
    });
    const fmt = (value: number) => numberFormat.format(value);

    const canCreate = $derived(can("habis_pakai.create"));
    const canUpdate = $derived(can("habis_pakai.update"));
    const canDelete = $derived(can("habis_pakai.delete"));
    const canStok = $derived(can("stok.record"));
    const hasRowActions = $derived(canStok || canUpdate || canDelete);

    /* ---------- list: everything is done on the server, the URL holds the state ---------- */
    let search = $state(filters.q);
    let kategoriFilter = $state(filters.kategori || "all");
    let statusFilter = $state(filters.status || "all");
    let lokasiFilter = $state(filters.lokasi || "all");
    let sortKey = $state<SortKey>(filters.sort);
    let sortDir = $state<"asc" | "desc">(filters.dir);
    let page = $state(barangs.current_page);
    let perPage = $state(barangs.per_page);
    let filtersOpen = $state(false);
    let expandedId = $state<number | null>(null);

    const activeFilterCount = $derived(
        [kategoriFilter, statusFilter, lokasiFilter].filter((v) => v !== "all")
            .length,
    );
    const hasActiveFilters = $derived(
        activeFilterCount > 0 || search.trim() !== "",
    );

    // Kode just scanned: once the reload finishes, one exact match opens the stock dialog.
    let pendingScan: string | null = null;

    function apply() {
        const scan = pendingScan;
        pendingScan = null;

        const params: Record<string, string | number> = {};

        if (search.trim() !== "") params.q = search.trim();
        if (kategoriFilter !== "all") params.kategori = kategoriFilter;
        if (statusFilter !== "all") params.status = statusFilter;
        if (lokasiFilter !== "all") params.lokasi = lokasiFilter;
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
            only: ["barangs", "filters"],
            onSuccess: (visit) => {
                if (scan === null || !canStok) return;

                const rows = (
                    visit.props as unknown as { barangs: { data: Row[] } }
                ).barangs.data;
                const hits = findByScan(rows, scan, (row) => [row.kode]);

                if (hits.length === 1) openStok(hits[0], "keluar");
            },
        });
    }

    // Page or page size changed (DataPagination binds both): load it.
    $effect(() => {
        if (page !== barangs.current_page || perPage !== barangs.per_page) {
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
        statusFilter = "all";
        lokasiFilter = "all";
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
    const statusLabel = $derived(
        statusFilter === "all"
            ? "Semua status"
            : (statusOptions.find((o) => o.value === statusFilter)?.label ??
                  "Semua status"),
    );
    const lokasiLabel = $derived(
        lokasiFilter === "all" ? "Semua lokasi" : lokasiFilter,
    );

    const emptyText = $derived(
        hasActiveFilters
            ? "Tidak ada barang yang cocok."
            : "Belum ada barang habis pakai.",
    );

    /* ---------- add / edit dialog ---------- */
    let formOpen = $state(false);
    let editing = $state<Row | null>(null);
    let formKategori = $state("");

    const formKategoriLabel = $derived(
        kategoriOptions.find((o) => String(o.id) === formKategori)?.nama ??
            "Pilih kategori",
    );

    function openCreate() {
        editing = null;
        formKategori =
            kategoriFilter !== "all"
                ? kategoriFilter
                : String(kategoriOptions[0]?.id ?? "");
        formOpen = true;
    }

    function openEdit(row: Row) {
        editing = row;
        formKategori = String(row.kategori_barang_id);
        formOpen = true;
    }

    /* ---------- stock dialog: tambah / pakai / koreksi ---------- */
    const STOK_META: Record<
        StokMode,
        { title: string; description: string; label: string; submit: string }
    > = {
        masuk: {
            title: "Tambah Stok",
            description: "Masukkan jumlah barang yang masuk.",
            label: "Jumlah Tambah",
            submit: "Tambah",
        },
        keluar: {
            title: "Pakai Stok",
            description: "Masukkan jumlah barang yang dipakai.",
            label: "Jumlah Pakai",
            submit: "Pakai",
        },
        koreksi: {
            title: "Koreksi Stok",
            description:
                "Sesuaikan stok, misalnya karena barang rusak atau salah hitung.",
            label: "Jumlah Koreksi",
            submit: "Simpan Koreksi",
        },
    };

    let stokOpen = $state(false);
    let stokTarget = $state<Row | null>(null);
    let stokMode = $state<StokMode>("masuk");
    let stokJumlah = $state<string | number | null>("");

    function openStok(row: Row, mode: StokMode) {
        stokTarget = row;
        stokMode = mode;
        stokJumlah = "";
        stokOpen = true;
    }

    // Preview of the stock after this mutasi (null until a number is typed).
    const stokSesudah = $derived.by(() => {
        if (!stokTarget || stokJumlah === "" || stokJumlah === null) {
            return null;
        }

        const n = Number(stokJumlah);

        if (!Number.isFinite(n)) return null;

        return stokTarget.jumlah + (stokMode === "keluar" ? -n : n);
    });

    /* ---------- delete dialog ---------- */
    let deleteOpen = $state(false);
    let deleting = $state<Row | null>(null);

    function askDelete(row: Row) {
        deleting = row;
        deleteOpen = true;
    }
</script>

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
                onSelect={() =>
                    router.visit(logIndex({ query: { barang: row.id } }).url)}
            >
                <History />
                Riwayat Stok
            </DropdownMenuItem>
            <DropdownMenuSeparator />
            {#if canStok}
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    onSelect={() => openStok(row, "masuk")}
                >
                    <Plus />
                    Tambah
                </DropdownMenuItem>
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    disabled={row.jumlah <= 0}
                    onSelect={() => openStok(row, "keluar")}
                >
                    <Minus />
                    Pakai
                </DropdownMenuItem>
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    onSelect={() => openStok(row, "koreksi")}
                >
                    <SlidersHorizontal />
                    Koreksi
                </DropdownMenuItem>
                {#if canUpdate || canDelete}
                    <DropdownMenuSeparator />
                {/if}
            {/if}
            {#if canUpdate}
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    onSelect={() => openEdit(row)}
                >
                    <Pencil />
                    Edit
                </DropdownMenuItem>
            {/if}
            {#if canDelete}
                <DropdownMenuItem
                    variant="destructive"
                    class="gap-2.5 rounded-lg px-3 py-2"
                    disabled={!row.can_delete}
                    onSelect={() => askDelete(row)}
                >
                    <Trash />
                    Hapus
                </DropdownMenuItem>
            {/if}
        </DropdownMenuContent>
    </DropdownMenu>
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

<AppHead title="Barang Habis Pakai" />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">
                Barang Habis Pakai
            </h1>
            <p class="text-sm text-muted-foreground">
                Stok barang habis pakai di gudang Kominfo.
            </p>
        </div>
        {#if canCreate}
            <Button onclick={openCreate} data-test="add-habis-pakai-button">
                <Plus />
                Tambah Barang
            </Button>
        {/if}
    </div>

    <div class="rounded-2xl border bg-card p-3.5 shadow-xs sm:p-4">
        <div class="flex items-center justify-end gap-2.5">
            <div class="relative max-w-full flex-1 sm:w-96 sm:flex-initial">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    type="search"
                    placeholder="Cari nama, kode, kategori, lokasi…"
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
                            pendingScan = scanned;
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
                aria-controls="habis-pakai-filter-drawer"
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
                id="habis-pakai-filter-drawer"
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
                        class="w-full text-xs font-semibold data-[size=sm]:h-8 data-[size=sm]:rounded-xl sm:w-48"
                        aria-label="Filter lokasi"
                    >
                        {lokasiLabel}
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all" label="Semua lokasi" />
                        {#each lokasiOptions as option (option)}
                            <SelectItem value={option} label={option} />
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
        class="hidden overflow-hidden rounded-2xl border bg-card shadow-xs md:block"
    >
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>{@render sortLabel("Barang", "nama")}</TableHead>
                    <TableHead>
                        {@render sortLabel("Jumlah", "jumlah")}
                    </TableHead>
                    <TableHead>
                        {@render sortLabel("Minimal", "minimal")}
                    </TableHead>
                    <TableHead>
                        {@render sortLabel("Lokasi Simpan", "lokasi")}
                    </TableHead>
                    <TableHead>
                        {@render sortLabel("Status", "status")}
                    </TableHead>
                    {#if hasRowActions}
                        <TableHead class="w-16 text-right">
                            <span class="sr-only">Aksi</span>
                        </TableHead>
                    {/if}
                </TableRow>
            </TableHeader>
            <TableBody>
                {#each barangs.data as row (row.id)}
                    <TableRow>
                        <TableCell>
                            <div class="flex items-center gap-3">
                                <CategoryIcon
                                    icon={row.kategori_icon}
                                    tipe="consumable"
                                />
                                <div class="min-w-0">
                                    <div class="leading-snug font-semibold">
                                        {row.nama}
                                    </div>
                                    {#if row.kode}
                                        <div
                                            class="font-mono text-xs text-muted-foreground"
                                        >
                                            {row.kode}
                                        </div>
                                    {/if}
                                    <div class="text-xs text-muted-foreground">
                                        {row.kategori_nama}
                                    </div>
                                </div>
                            </div>
                        </TableCell>
                        <TableCell>
                            <span class="font-mono text-sm font-semibold">
                                {fmt(row.jumlah)}
                            </span>
                            <span class="text-xs text-muted-foreground">
                                {row.satuan}
                            </span>
                        </TableCell>
                        <TableCell>
                            <span class="font-mono text-sm">
                                {fmt(row.minimal)}
                            </span>
                            <span class="text-xs text-muted-foreground">
                                {row.satuan}
                            </span>
                        </TableCell>
                        <TableCell>{row.lokasi_simpan ?? "-"}</TableCell>
                        <TableCell>
                            <StokStatusBadge status={row.status} />
                        </TableCell>
                        {#if hasRowActions}
                            <TableCell class="text-right">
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
    <div class="space-y-3 md:hidden">
        {#each barangs.data as row (row.id)}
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
                            <p class="text-sm leading-snug font-semibold">
                                {row.nama}
                            </p>
                            {#if row.kode}
                                <p
                                    class="font-mono text-xs text-muted-foreground"
                                >
                                    {row.kode}
                                </p>
                            {/if}
                            <p class="text-xs text-muted-foreground">
                                {row.kategori_nama}
                            </p>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <span class="font-mono text-sm font-semibold">
                                    {fmt(row.jumlah)}
                                    <span
                                        class="font-sans text-xs font-normal text-muted-foreground"
                                    >
                                        {row.satuan}
                                    </span>
                                </span>
                                <StokStatusBadge status={row.status} />
                            </div>
                        </div>
                    </button>
                    {#if hasRowActions}
                        {@render rowActions(row)}
                    {/if}
                </div>

                {#if expandedId === row.id}
                    <dl class="mt-3 grid gap-2.5 border-t pt-3 text-xs">
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">Stok Minimal</dt>
                            <dd class="font-mono font-medium">
                                {fmt(row.minimal)}
                                {row.satuan}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">Lokasi Simpan</dt>
                            <dd class="font-medium">
                                {row.lokasi_simpan ?? "-"}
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

    <DataPagination total={barangs.total} bind:page bind:perPage />
</div>

<!-- Add / edit dialog -->
<Dialog bind:open={formOpen}>
    <DialogContent class="sm:max-w-2xl">
        <DialogHeader>
            <DialogTitle>
                {editing
                    ? "Edit Barang Habis Pakai"
                    : "Tambah Barang Habis Pakai"}
            </DialogTitle>
            <DialogDescription>
                {editing
                    ? "Stok diubah lewat Tambah, Pakai, atau Koreksi Stok."
                    : "Isi data barang, lalu simpan."}
            </DialogDescription>
        </DialogHeader>

        {#key editing?.id ?? "new"}
            <Form
                {...editing
                    ? HabisPakaiController.update.form(editing.id)
                    : HabisPakaiController.store.form()}
                class="space-y-4"
                options={{ preserveScroll: true }}
                onSuccess={() => (formOpen = false)}
            >
                {#snippet children({ errors, processing })}
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="grid gap-2 sm:col-span-2">
                            <Label for="habis-pakai-nama">Nama Barang</Label>
                            <Input
                                id="habis-pakai-nama"
                                name="nama"
                                value={editing?.nama ?? ""}
                                maxlength={200}
                                required
                                autocomplete="off"
                                placeholder="Contoh: Konektor RJ45 Cat6 Belden"
                            />
                            <InputError message={errors.nama} />
                        </div>
                        <div class="grid gap-2 sm:col-span-2">
                            <Label for="habis-pakai-kode">Kode Barang</Label>
                            <KodeInput
                                id="habis-pakai-kode"
                                name="kode"
                                value={editing?.kode ?? ""}
                                maxlength={50}
                                autocomplete="off"
                                placeholder="Opsional, contoh: 405.18.00001.2026"
                            />
                            <InputError message={errors.kode} />
                        </div>
                        <div class="grid gap-2">
                            <Label for="habis-pakai-kategori">Kategori</Label>
                            <Select
                                type="single"
                                name="kategori_barang_id"
                                bind:value={formKategori}
                            >
                                <SelectTrigger
                                    id="habis-pakai-kategori"
                                    class="w-full"
                                >
                                    {formKategoriLabel}
                                </SelectTrigger>
                                <SelectContent>
                                    {#each kategoriOptions as option (option.id)}
                                        <SelectItem
                                            value={String(option.id)}
                                            label={option.nama}
                                        />
                                    {/each}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.kategori_barang_id} />
                        </div>

                        <div class="grid gap-2">
                            <Label for="habis-pakai-satuan">Satuan</Label>
                            <CreatableCombobox
                                id="habis-pakai-satuan"
                                name="satuan"
                                value={editing?.satuan ?? ""}
                                options={satuanOptions}
                                maxlength={30}
                                required
                                placeholder="Pilih atau ketik satuan baru…"
                                emptyText="Ketik untuk menambah satuan."
                            />
                            <InputError message={errors.satuan} />
                        </div>

                        {#if !editing}
                            <div class="grid gap-2">
                                <Label for="habis-pakai-jumlah">
                                    Stok Awal
                                </Label>
                                <Input
                                    id="habis-pakai-jumlah"
                                    type="number"
                                    name="jumlah"
                                    min={0}
                                    step="any"
                                    value="0"
                                    required
                                    class="font-mono"
                                />
                                <InputError message={errors.jumlah} />
                            </div>
                        {/if}

                        <div class="grid gap-2">
                            <Label for="habis-pakai-minimal">
                                Stok Minimal
                            </Label>
                            <Input
                                id="habis-pakai-minimal"
                                type="number"
                                name="minimal"
                                min={0}
                                step="any"
                                value={editing ? String(editing.minimal) : "0"}
                                required
                                class="font-mono"
                            />

                            <InputError message={errors.minimal} />
                        </div>

                        <div class="grid gap-2 sm:col-span-2">
                            <Label for="habis-pakai-lokasi">
                                Lokasi Simpan
                            </Label>
                            <CreatableCombobox
                                id="habis-pakai-lokasi"
                                name="lokasi_simpan"
                                value={editing?.lokasi_simpan ?? ""}
                                options={lokasiOptions}
                                maxlength={150}
                                placeholder="Pilih atau ketik lokasi simpan baru…"
                                emptyText="Belum ada lokasi. Ketik untuk menambah."
                            />
                            <InputError message={errors.lokasi_simpan} />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onclick={() => (formOpen = false)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            disabled={processing}
                            data-test="save-habis-pakai-button"
                        >
                            Simpan
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/key}
    </DialogContent>
</Dialog>

<!-- Stock dialog: tambah / pakai / koreksi -->
<Dialog bind:open={stokOpen}>
    <DialogContent class="sm:max-w-md">
        <DialogHeader>
            <DialogTitle>{STOK_META[stokMode].title}</DialogTitle>
            <DialogDescription>
                {STOK_META[stokMode].description}
            </DialogDescription>
        </DialogHeader>

        {#if stokTarget}
            {@const target = stokTarget}
            {#if stokMode !== "koreksi"}
                <div
                    class="grid grid-cols-2 gap-2"
                    role="group"
                    aria-label="Jenis mutasi stok"
                >
                    <Button
                        type="button"
                        variant={stokMode === "masuk" ? "default" : "outline"}
                        aria-pressed={stokMode === "masuk"}
                        onclick={() => (stokMode = "masuk")}
                    >
                        Tambah
                    </Button>
                    <Button
                        type="button"
                        variant={stokMode === "keluar" ? "default" : "outline"}
                        aria-pressed={stokMode === "keluar"}
                        onclick={() => (stokMode = "keluar")}
                    >
                        Pakai
                    </Button>
                </div>
            {/if}
            {#key `${target.id}-${stokMode}`}
                <Form
                    {...HabisPakaiController.mutasi.form(target.id)}
                    class="space-y-4"
                    options={{ preserveScroll: true }}
                    onSuccess={() => (stokOpen = false)}
                >
                    {#snippet children({ errors, processing })}
                        <input type="hidden" name="tipe" value={stokMode} />

                        <div class="grid gap-2">
                            <Label for="stok-nama">Nama Barang</Label>
                            <Input
                                id="stok-nama"
                                value={target.nama}
                                readonly
                            />
                            <p class="text-xs text-muted-foreground">
                                Stok saat ini:
                                <span class="font-mono font-semibold">
                                    {fmt(target.jumlah)}
                                    {target.satuan}
                                </span>
                            </p>
                            <InputError message={errors.tipe} />
                        </div>

                        <div class="grid gap-2">
                            <Label for="stok-jumlah">
                                {STOK_META[stokMode].label}
                            </Label>
                            <div class="flex items-center gap-2">
                                <Input
                                    id="stok-jumlah"
                                    type="number"
                                    name="jumlah"
                                    step="any"
                                    min={stokMode === "koreksi"
                                        ? undefined
                                        : 0.01}
                                    max={stokMode === "keluar"
                                        ? target.jumlah
                                        : undefined}
                                    required
                                    placeholder="0"
                                    class="font-mono"
                                    bind:value={stokJumlah}
                                />
                                <span
                                    class="shrink-0 text-sm text-muted-foreground"
                                >
                                    {target.satuan}
                                </span>
                            </div>
                            {#if stokMode === "koreksi"}
                                <p class="text-xs text-muted-foreground">
                                    Isi angka positif untuk menambah, negatif
                                    untuk mengurangi (contoh: -2).
                                </p>
                            {/if}
                            {#if stokSesudah !== null}
                                <p
                                    class={stokSesudah < 0
                                        ? "text-xs font-medium text-destructive"
                                        : "text-xs text-muted-foreground"}
                                >
                                    Stok setelah ini:
                                    <span class="font-mono font-semibold">
                                        {fmt(stokSesudah)}
                                        {target.satuan}
                                    </span>
                                </p>
                            {/if}
                            <InputError message={errors.jumlah} />
                        </div>

                        <div class="grid gap-2">
                            <Label for="stok-catatan">
                                Catatan{stokMode === "koreksi"
                                    ? ""
                                    : " (opsional)"}
                            </Label>
                            <Textarea
                                id="stok-catatan"
                                name="catatan"
                                maxlength={500}
                                rows={3}
                                required={stokMode === "koreksi"}
                                placeholder={stokMode === "koreksi"
                                    ? "Alasan koreksi, contoh: 2 pcs rusak"
                                    : ""}
                            />
                            <InputError message={errors.catatan} />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onclick={() => (stokOpen = false)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={processing}
                                data-test="save-stok-button"
                            >
                                {STOK_META[stokMode].submit}
                            </Button>
                        </DialogFooter>
                    {/snippet}
                </Form>
            {/key}
        {/if}
    </DialogContent>
</Dialog>

<!-- Delete confirmation -->
<Dialog bind:open={deleteOpen}>
    <DialogContent class="sm:max-w-md">
        <DialogHeader>
            <DialogTitle>Hapus barang?</DialogTitle>
            <DialogDescription>
                Barang “{deleting?.nama}” akan dihapus. Tindakan ini tidak dapat
                dibatalkan.
            </DialogDescription>
        </DialogHeader>

        {#if deleting}
            <Form
                {...HabisPakaiController.destroy.form(deleting.id)}
                options={{ preserveScroll: true }}
                onSuccess={() => (deleteOpen = false)}
            >
                {#snippet children({ processing })}
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onclick={() => (deleteOpen = false)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            variant="destructive"
                            disabled={processing}
                            data-test="confirm-delete-habis-pakai-button"
                        >
                            Hapus
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>
