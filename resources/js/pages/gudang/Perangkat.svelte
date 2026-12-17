<script module lang="ts">
    import { index } from "@/routes/gudang/perangkat";

    export const layout = {
        breadcrumbs: [
            {
                title: "Gudang Perangkat",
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
    import Pencil from "@lucide/svelte/icons/pencil";
    import Plus from "@lucide/svelte/icons/plus";
    import Search from "@lucide/svelte/icons/search";
    import Trash from "@lucide/svelte/icons/trash";
    import { untrack } from "svelte";
    import PerangkatController from "@/actions/App/Http/Controllers/Gudang/PerangkatController";
    import AppHead from "@/components/AppHead.svelte";
    import CategoryIcon from "@/components/CategoryIcon.svelte";
    import DataPagination from "@/components/DataPagination.svelte";
    import InputError from "@/components/InputError.svelte";
    import KondisiBadge from "@/components/KondisiBadge.svelte";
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
    import { isValidSerial } from "@/lib/kodeScan";
    import CreatableCombobox from "@/components/CreatableCombobox.svelte";
    import KodeInput from "@/components/KodeInput.svelte";
    import ScanButton from "@/components/ScanButton.svelte";
    import SerialInput from "@/components/SerialInput.svelte";
    import GudangHilangDialog from "@/components/GudangHilangDialog.svelte";
    import PackageX from "@lucide/svelte/icons/package-x";
    import InstallDevice from "@lucide/svelte/icons/hard-drive-download";
    import PasangDialog, {
        type PasangOptions,
    } from "@/components/PasangDialog.svelte";
    import RefreshCw from "@lucide/svelte/icons/refresh-cw";
    import GudangKondisiDialog from "@/components/GudangKondisiDialog.svelte";

    type SortKey = "nama" | "serial" | "lokasi" | "kondisi" | "tahun";
    type Row = {
        id: number;
        nama: string;
        serial: string | null;
        kode: string;
        tahun: number | null;
        lokasi: string | null;
        catatan: string | null;
        kategori_barang_id: number;
        kategori_nama: string;
        kategori_icon: string | null;
        kondisi_id: number;
        kondisi_nama: string;
        can_delete: boolean;
        can_pasang: boolean;
    };
    type KategoriOption = { id: number; nama: string; icon: string | null };
    type KondisiOption = { id: number; kondisi: string };

    let {
        barangs,
        filters,
        kategoriOptions,
        kondisiOptions,
        kondisiFilterOptions,
        lokasiOptions,
        pasangOptions = null,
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
            kondisi: string;
            lokasi: string;
            sort: SortKey;
            dir: "asc" | "desc";
        };
        kategoriOptions: KategoriOption[];
        kondisiOptions: KondisiOption[];
        kondisiFilterOptions: KondisiOption[];
        lokasiOptions: string[];
        pasangOptions?: PasangOptions | null;
    } = $props();

    const canCreate = $derived(can("barang.create"));
    const canUpdate = $derived(can("barang.update"));
    const canDelete = $derived(can("barang.delete"));
    const canHilang = $derived(can("hilang.record"));
    const canPasang = $derived(
        can("distribusi.create") && pasangOptions !== null,
    );
    const hasRowActions = $derived(
        canUpdate || canHilang || canDelete || canPasang,
    );

    let hilangOpen = $state(false);
    let hilangTarget = $state<Row | null>(null);
    let pasangOpen = $state(false);
    let pasangTarget = $state<Row | null>(null);
    let kondisiOpen = $state(false);
    let kondisiTarget = $state<Row | null>(null);

    /* ---------- list: everything is done on the server, the URL holds the state ---------- */
    let search = $state(filters.q);
    let kategoriFilter = $state(filters.kategori || "all");
    let kondisiFilter = $state(filters.kondisi || "all");
    let lokasiFilter = $state(filters.lokasi || "all");
    let sortKey = $state<SortKey>(filters.sort);
    let sortDir = $state<"asc" | "desc">(filters.dir);
    let page = $state(barangs.current_page);
    let perPage = $state(barangs.per_page);
    let filtersOpen = $state(false);
    let expandedId = $state<number | null>(null);

    const activeFilterCount = $derived(
        [kategoriFilter, kondisiFilter, lokasiFilter].filter((v) => v !== "all")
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
        kondisiFilter = "all";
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
    const kondisiLabel = $derived(
        kondisiFilter === "all"
            ? "Semua kondisi"
            : (kondisiFilterOptions.find((o) => String(o.id) === kondisiFilter)
                  ?.kondisi ?? "Semua kondisi"),
    );
    const lokasiLabel = $derived(
        lokasiFilter === "all" ? "Semua lokasi" : lokasiFilter,
    );

    const emptyText = $derived(
        hasActiveFilters
            ? "Tidak ada perangkat yang cocok."
            : "Belum ada perangkat di gudang.",
    );

    /* ---------- add / edit dialog ---------- */
    const currentYear = new Date().getFullYear();

    let formOpen = $state(false);
    let editing = $state<Row | null>(null);
    let formKategori = $state("");
    let formKondisi = $state("");

    const formKategoriLabel = $derived(
        kategoriOptions.find((o) => String(o.id) === formKategori)?.nama ??
            "Pilih kategori",
    );
    const formKondisiLabel = $derived(
        kondisiOptions.find((o) => String(o.id) === formKondisi)?.kondisi ??
            "Pilih kondisi",
    );

    function openCreate() {
        editing = null;
        formKategori =
            kategoriFilter !== "all"
                ? kategoriFilter
                : String(kategoriOptions[0]?.id ?? "");
        const baik = kondisiOptions.find((o) => o.kondisi === "Baik");
        formKondisi = String(baik?.id ?? kondisiOptions[0]?.id ?? "");
        formOpen = true;
    }

    function openEdit(row: Row) {
        editing = row;
        formKategori = String(row.kategori_barang_id);
        formOpen = true;
    }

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
            {#if canUpdate}
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    onSelect={() => openEdit(row)}
                >
                    <Pencil />
                    Edit
                </DropdownMenuItem>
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
            {#if canPasang && row.can_pasang}
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    onSelect={() => {
                        pasangTarget = row;
                        pasangOpen = true;
                    }}
                >
                    <InstallDevice />
                    Pasang Alat
                </DropdownMenuItem>
            {/if}
            {#if canHilang}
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

<GudangHilangDialog bind:open={hilangOpen} barang={hilangTarget} />
<GudangKondisiDialog
    bind:open={kondisiOpen}
    barang={kondisiTarget}
    {kondisiOptions}
/>

{#if pasangOptions && pasangTarget}
    <PasangDialog
        bind:open={pasangOpen}
        options={pasangOptions}
        initialBarangId={pasangTarget.id}
        lockBarang
    />
{/if}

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

<AppHead title="Perangkat Gudang" />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">
                Perangkat Jaringan
            </h1>
            <p class="text-sm text-muted-foreground">
                Data perangkat jaringan yang belum dipasang di gudang Kominfo.
            </p>
        </div>
        {#if canCreate}
            <Button onclick={openCreate} data-test="add-perangkat-button">
                <Plus />
                Tambah Perangkat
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
                    placeholder="Cari nama, SN, kode, lokasi…"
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
                aria-controls="perangkat-filter-drawer"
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
                id="perangkat-filter-drawer"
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
                        {#each kondisiFilterOptions as option (option.id)}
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
                    <TableHead>
                        {@render sortLabel("Perangkat", "nama")}
                    </TableHead>
                    <TableHead>
                        {@render sortLabel("Serial / Kode", "serial")}
                    </TableHead>
                    <TableHead>
                        {@render sortLabel("Penyimpanan", "lokasi")}
                    </TableHead>
                    <TableHead>
                        {@render sortLabel("Kondisi", "kondisi")}
                    </TableHead>
                    <TableHead>{@render sortLabel("Tahun", "tahun")}</TableHead>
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
                                    tipe="non_consumable"
                                />
                                <div class="min-w-0">
                                    <div class="leading-snug font-semibold">
                                        {row.nama}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {row.kategori_nama}
                                    </div>
                                </div>
                            </div>
                        </TableCell>
                        <TableCell>
                            <div class="font-mono text-xs font-semibold">
                                SN: {row.serial ?? "-"}
                            </div>
                            <div
                                class="font-mono text-[11px] text-muted-foreground"
                            >
                                Kode: {row.kode}
                            </div>
                        </TableCell>
                        <TableCell>{row.lokasi ?? "-"}</TableCell>
                        <TableCell>
                            <KondisiBadge nama={row.kondisi_nama} />
                        </TableCell>
                        <TableCell>{row.tahun ?? "-"}</TableCell>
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
                            <p class="text-xs text-muted-foreground">
                                {row.kategori_nama}
                            </p>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <span class="text-xs text-muted-foreground">
                                    {row.lokasi ?? "-"}
                                </span>
                                <KondisiBadge nama={row.kondisi_nama} />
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
                            <dt class="text-muted-foreground">Tahun</dt>
                            <dd class="font-medium">{row.tahun ?? "-"}</dd>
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
                {editing ? "Edit Perangkat" : "Tambah Perangkat"}
            </DialogTitle>
            <DialogDescription>
                Isi data perangkat, lalu simpan.
            </DialogDescription>
        </DialogHeader>

        {#key editing?.id ?? "new"}
            <Form
                {...editing
                    ? PerangkatController.update.form(editing.id)
                    : PerangkatController.store.form()}
                class="space-y-4"
                options={{ preserveScroll: true }}
                onSuccess={() => (formOpen = false)}
            >
                {#snippet children({ errors, processing })}
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="grid gap-2 sm:col-span-2">
                            <Label for="perangkat-nama">Nama Perangkat</Label>
                            <Input
                                id="perangkat-nama"
                                name="nama"
                                value={editing?.nama ?? ""}
                                maxlength={200}
                                required
                                autocomplete="off"
                                placeholder="Contoh: MikroTik RB4011"
                            />
                            <InputError message={errors.nama} />
                        </div>

                        <div class="grid gap-2 content-start">
                            <Label for="perangkat-kategori">Kategori</Label>
                            <Select
                                type="single"
                                name="kategori_barang_id"
                                bind:value={formKategori}
                            >
                                <SelectTrigger
                                    id="perangkat-kategori"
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

                        <div class="grid gap-2 content-start">
                            <Label for="perangkat-lokasi">Lokasi</Label>
                            <CreatableCombobox
                                id="perangkat-lokasi"
                                name="lokasi"
                                value={editing?.lokasi ?? ""}
                                options={lokasiOptions}
                                maxlength={150}
                                required
                                placeholder="Pilih atau ketik lokasi baru…"
                                createLabel=" "
                                emptyText="Belum ada lokasi. Ketik untuk menambah."
                            />
                            <InputError message={errors.lokasi} />
                        </div>

                        <div class="grid gap-2 content-start">
                            <Label for="perangkat-serial">Serial Number</Label>
                            <SerialInput
                                id="perangkat-serial"
                                name="serial"
                                value={editing?.serial ?? ""}
                                maxlength={100}
                                autocomplete="off"
                                placeholder="D9280F441A2B"
                            />
                            <InputError message={errors.serial} />
                        </div>

                        <div class="grid gap-2 content-start">
                            <Label for="perangkat-kode">Kode Barang</Label>
                            <KodeInput
                                id="perangkat-kode"
                                name="kode"
                                value={editing?.kode ?? ""}
                                maxlength={50}
                                required
                                autocomplete="off"
                                placeholder="1.3.2.10.02.04.012"
                            />
                            <InputError message={errors.kode} />
                        </div>

                        {#if !editing}
                            <div class="grid gap-2 content-start">
                                <Label for="perangkat-kondisi">Kondisi</Label>
                                <Select
                                    type="single"
                                    name="kondisi_id"
                                    bind:value={formKondisi}
                                >
                                    <SelectTrigger
                                        id="perangkat-kondisi"
                                        class="w-full"
                                    >
                                        {formKondisiLabel}
                                    </SelectTrigger>
                                    <SelectContent>
                                        {#each kondisiOptions.filter((o) => o.kondisi !== "Rusak Total") as option (option.id)}
                                            <SelectItem
                                                value={String(option.id)}
                                                label={option.kondisi}
                                            />
                                        {/each}
                                    </SelectContent>
                                </Select>
                                <!-- <p class="text-xs text-muted-foreground">
                                    Perubahan kondisi dicatat di riwayat kondisi.
                                </p> -->
                                <InputError message={errors.kondisi_id} />
                            </div>
                        {/if}

                        <div class="grid gap-2 content-start">
                            <Label for="perangkat-tahun">Tahun Pengadaan</Label>
                            <Input
                                id="perangkat-tahun"
                                type="number"
                                name="tahun"
                                min={2000}
                                max={currentYear + 1}
                                value={editing
                                    ? (editing.tahun ?? "")
                                    : currentYear}
                            />
                            <InputError message={errors.tahun} />
                        </div>

                        <div class="grid gap-2 sm:col-span-2">
                            <Label for="perangkat-catatan">Catatan</Label>
                            <Textarea
                                id="perangkat-catatan"
                                name="catatan"
                                value={editing?.catatan ?? ""}
                                maxlength={1000}
                                rows={3}
                            />
                            <InputError message={errors.catatan} />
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
                            data-test="save-perangkat-button"
                        >
                            Simpan
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/key}
    </DialogContent>
</Dialog>

<!-- Delete confirmation -->
<Dialog bind:open={deleteOpen}>
    <DialogContent class="sm:max-w-md">
        <DialogHeader>
            <DialogTitle>Hapus perangkat?</DialogTitle>
            <DialogDescription>
                Perangkat “{deleting?.nama}” akan dihapus. Tindakan ini tidak
                dapat dibatalkan.
            </DialogDescription>
        </DialogHeader>

        {#if deleting}
            <Form
                {...PerangkatController.destroy.form(deleting.id)}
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
                            data-test="confirm-delete-perangkat-button"
                        >
                            Hapus
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>
