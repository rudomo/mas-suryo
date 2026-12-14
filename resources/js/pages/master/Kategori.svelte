<script module lang="ts">
    import { index } from "@/routes/master/kategori";

    export const layout = {
        breadcrumbs: [
            {
                title: "Kategori Barang",
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Form } from "@inertiajs/svelte";
    import ArrowDown from "@lucide/svelte/icons/arrow-down";
    import ArrowUp from "@lucide/svelte/icons/arrow-up";
    import Ellipsis from "@lucide/svelte/icons/ellipsis";
    import Funnel from "@lucide/svelte/icons/funnel";
    import Pencil from "@lucide/svelte/icons/pencil";
    import Plus from "@lucide/svelte/icons/plus";
    import Search from "@lucide/svelte/icons/search";
    import Trash from "@lucide/svelte/icons/trash";
    import KategoriBarangController from "@/actions/App/Http/Controllers/Master/KategoriBarangController";
    import AppHead from "@/components/AppHead.svelte";
    import CategoryIcon from "@/components/CategoryIcon.svelte";
    import DataPagination from "@/components/DataPagination.svelte";
    import InputError from "@/components/InputError.svelte";
    import { Badge } from "@/components/ui/badge";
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
    import { can } from "@/lib/can";
    import { CATEGORY_ICONS, resolveCategoryIcon } from "@/lib/categoryIcons";
    import { cn } from "@/lib/utils";

    type Kategori = {
        id: number;
        nama: string;
        tipe: string;
        icon: string | null;
        used_count: number;
    };
    type TipeOption = { value: string; label: string };
    type SortKey = "nama" | "tipe" | "used_count";

    let {
        kategoris,
        tipeOptions,
    }: {
        kategoris: Kategori[];
        tipeOptions: TipeOption[];
    } = $props();

    const canCreate = $derived(can("master.create"));
    const canUpdate = $derived(can("master.update"));
    const canDelete = $derived(can("master.delete"));
    const hasRowActions = $derived(canUpdate || canDelete);
    const tipeLabel: Record<string, string> = $derived(
        Object.fromEntries(tipeOptions.map((o) => [o.value, o.label])),
    );

    /* ---------- list: search, filter, sort, paginate (all in the browser) ---------- */
    let perPage = $state(10);
    let search = $state("");
    let tipeFilter = $state("all");
    let sortKey = $state<SortKey>("nama");
    let sortDir = $state<"asc" | "desc">("asc");
    let currentPage = $state(1);
    let filtersOpen = $state(false);

    const activeFilterCount = $derived(tipeFilter !== "all" ? 1 : 0);
    const hasActiveFilters = $derived(
        activeFilterCount > 0 || search.trim() !== "",
    );

    function resetFilters() {
        search = "";
        tipeFilter = "all";
        currentPage = 1;
    }
    const filtered = $derived.by(() => {
        const q = search.trim().toLowerCase();

        return kategoris.filter(
            (k) =>
                (tipeFilter === "all" || k.tipe === tipeFilter) &&
                (!q || k.nama.toLowerCase().includes(q)),
        );
    });

    const sorted = $derived.by(() => {
        const dir = sortDir === "asc" ? 1 : -1;

        return [...filtered].sort((a, b) => {
            const av = a[sortKey];
            const bv = b[sortKey];
            const cmp =
                typeof av === "number" && typeof bv === "number"
                    ? av - bv
                    : String(av).localeCompare(String(bv), "id");

            return cmp * dir;
        });
    });

    const pageCount = $derived(Math.max(1, Math.ceil(sorted.length / perPage)));
    const safePage = $derived(Math.min(currentPage, pageCount));
    const paged = $derived(
        sorted.slice((safePage - 1) * perPage, safePage * perPage),
    );

    function toggleSort(key: SortKey) {
        if (sortKey === key) {
            sortDir = sortDir === "asc" ? "desc" : "asc";
        } else {
            sortKey = key;
            sortDir = "asc";
        }
    }

    const usedText = (k: Kategori) =>
        k.used_count > 0 ? `${k.used_count} item` : "Belum digunakan";

    const emptyText = $derived(
        kategoris.length === 0
            ? "Belum ada kategori."
            : "Tidak ada kategori yang cocok.",
    );

    /* ---------- add / edit dialog ---------- */
    let formOpen = $state(false);
    let editing = $state<Kategori | null>(null);
    let formTipe = $state("");
    let formIcon = $state("");

    // A category that is already used by items must keep its tipe (the server enforces this too).
    const tipeLocked = $derived(editing !== null && editing.used_count > 0);
    const defaultIcon = $derived(resolveCategoryIcon(null, formTipe));

    function openCreate() {
        editing = null;
        formTipe =
            tipeFilter !== "all" ? tipeFilter : (tipeOptions[0]?.value ?? "");
        formIcon = "";
        formOpen = true;
    }

    function openEdit(k: Kategori) {
        editing = k;
        formTipe = k.tipe;
        formIcon = k.icon ?? "";
        formOpen = true;
    }

    /* ---------- delete dialog ---------- */
    let deleteOpen = $state(false);
    let deleting = $state<Kategori | null>(null);

    function askDelete(k: Kategori) {
        deleting = k;
        deleteOpen = true;
    }
</script>

{#snippet rowActions(k: Kategori)}
    <DropdownMenu>
        <DropdownMenuTrigger>
            {#snippet child({ props })}
                <Button
                    {...props}
                    variant="ghost"
                    size="icon"
                    aria-label="Aksi untuk {k.nama}"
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
                    onSelect={() => openEdit(k)}
                >
                    <Pencil />
                    Edit
                </DropdownMenuItem>
            {/if}
            {#if canDelete}
                <DropdownMenuItem
                    variant="destructive"
                    class="gap-2.5 rounded-lg px-3 py-2"
                    disabled={k.used_count > 0}
                    onSelect={() => askDelete(k)}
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

<AppHead title="Kategori Barang" />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">
                Kategori Barang
            </h1>
            <p class="text-sm text-muted-foreground">
                Kelompok untuk perangkat dan barang habis pakai.
            </p>
        </div>
        {#if canCreate}
            <Button onclick={openCreate} data-test="add-kategori-button">
                <Plus />
                Tambah Kategori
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
                    placeholder="Cari nama kategori…"
                    class="h-8 pl-9 text-xs md:text-xs"
                    bind:value={search}
                    oninput={() => (currentPage = 1)}
                />
            </div>

            <Button
                type="button"
                variant="outline"
                class="shrink-0 max-sm:px-2.5"
                aria-label="Filter"
                aria-expanded={filtersOpen}
                aria-controls="kategori-filter-drawer"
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
                id="kategori-filter-drawer"
                class="mt-3 flex flex-col items-stretch gap-2.5 border-t pt-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-end"
            >
                <Select
                    type="single"
                    bind:value={tipeFilter}
                    onValueChange={() => (currentPage = 1)}
                >
                    <SelectTrigger
                        size="sm"
                        class="w-full text-xs font-semibold data-[size=sm]:h-8 data-[size=sm]:rounded-xl sm:w-56"
                        aria-label="Filter tipe"
                    >
                        {tipeFilter === "all"
                            ? "Semua tipe kategori"
                            : (tipeLabel[tipeFilter] ?? "Semua tipe kategori")}
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all" label="Semua tipe kategori" />
                        {#each tipeOptions as option (option.value)}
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
        class="hidden overflow-hidden rounded-2xl border bg-card shadow-xs md:block"
    >
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>{@render sortLabel("Nama", "nama")}</TableHead>
                    <TableHead>{@render sortLabel("Tipe", "tipe")}</TableHead>
                    <TableHead>
                        {@render sortLabel("Digunakan", "used_count")}
                    </TableHead>
                    {#if hasRowActions}
                        <TableHead class="w-16 text-right">
                            <span class="sr-only">Aksi</span>
                        </TableHead>
                    {/if}
                </TableRow>
            </TableHeader>
            <TableBody>
                {#each paged as k (k.id)}
                    <TableRow>
                        <TableCell>
                            <div class="flex items-center gap-3">
                                <CategoryIcon icon={k.icon} tipe={k.tipe} />
                                <span class="font-medium">{k.nama}</span>
                            </div>
                        </TableCell>
                        <TableCell>
                            <Badge variant="secondary">
                                {tipeLabel[k.tipe] ?? k.tipe}
                            </Badge>
                        </TableCell>
                        <TableCell class="text-muted-foreground">
                            {usedText(k)}
                        </TableCell>
                        {#if hasRowActions}
                            <TableCell class="text-right">
                                {@render rowActions(k)}
                            </TableCell>
                        {/if}
                    </TableRow>
                {:else}
                    <TableRow>
                        <TableCell
                            colspan={hasRowActions ? 4 : 3}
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
        {#each paged as k (k.id)}
            <div
                class="flex items-center gap-3 rounded-2xl border bg-card p-3 shadow-xs"
            >
                <CategoryIcon icon={k.icon} tipe={k.tipe} class="flex" />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold">{k.nama}</p>
                    <p class="text-xs text-muted-foreground">
                        {tipeLabel[k.tipe] ?? k.tipe} · {usedText(k)}
                    </p>
                </div>
                {#if hasRowActions}
                    {@render rowActions(k)}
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

    <DataPagination
        total={sorted.length}
        bind:page={currentPage}
        bind:perPage
    />
</div>

<!-- Add / edit dialog -->
<Dialog bind:open={formOpen}>
    <DialogContent class="sm:max-w-md">
        <DialogHeader>
            <DialogTitle>
                {editing ? "Edit Kategori" : "Tambah Kategori"}
            </DialogTitle>
            <DialogDescription>
                {editing
                    ? "Ubah nama, tipe, atau ikon kategori."
                    : "Buat kategori baru untuk mengelompokkan barang."}
            </DialogDescription>
        </DialogHeader>

        {#key editing?.id ?? "new"}
            <Form
                {...editing
                    ? KategoriBarangController.update.form(editing.id)
                    : KategoriBarangController.store.form()}
                class="space-y-4"
                options={{ preserveScroll: true }}
                onSuccess={() => (formOpen = false)}
            >
                {#snippet children({ errors, processing })}
                    <div class="grid gap-2">
                        <Label for="kategori-tipe">Tipe</Label>
                        {#if tipeLocked && editing}
                            <Input
                                id="kategori-tipe"
                                value={tipeLabel[editing.tipe] ?? editing.tipe}
                                disabled
                            />
                            <input
                                type="hidden"
                                name="tipe"
                                value={editing.tipe}
                            />
                            <p class="text-xs text-muted-foreground">
                                Tipe tidak dapat diubah karena kategori sedang
                                digunakan.
                            </p>
                        {:else}
                            <Select
                                type="single"
                                name="tipe"
                                bind:value={formTipe}
                            >
                                <SelectTrigger
                                    id="kategori-tipe"
                                    class="w-full"
                                >
                                    {tipeLabel[formTipe] ?? "Pilih tipe"}
                                </SelectTrigger>
                                <SelectContent>
                                    {#each tipeOptions as option (option.value)}
                                        <SelectItem
                                            value={option.value}
                                            label={option.label}
                                        />
                                    {/each}
                                </SelectContent>
                            </Select>
                        {/if}
                        <InputError message={errors.tipe} />
                    </div>

                    <div class="grid gap-2">
                        <Label for="kategori-nama">Nama</Label>
                        <Input
                            id="kategori-nama"
                            name="nama"
                            value={editing?.nama ?? ""}
                            maxlength={100}
                            required
                            autocomplete="off"
                            placeholder="Contoh: Router"
                        />
                        <InputError message={errors.nama} />
                    </div>

                    <div class="grid gap-2">
                        <Label>Ikon</Label>
                        <div
                            class="grid max-h-44 grid-cols-6 gap-2 overflow-y-auto p-1"
                            role="radiogroup"
                            aria-label="Pilih ikon"
                        >
                            <label class="cursor-pointer" title="Default">
                                <input
                                    type="radio"
                                    name="icon"
                                    value=""
                                    bind:group={formIcon}
                                    class="peer sr-only"
                                />
                                <span
                                    class="flex size-10 items-center justify-center rounded-xl border border-dashed bg-muted transition-colors hover:bg-accent peer-checked:border-solid peer-checked:border-primary peer-checked:ring-2 peer-checked:ring-primary/40 peer-focus-visible:ring-2 peer-focus-visible:ring-ring"
                                >
                                    <defaultIcon.icon
                                        class={cn("size-4", defaultIcon.color)}
                                    />
                                </span>
                            </label>
                            {#each Object.entries(CATEGORY_ICONS) as [key, def] (key)}
                                <label class="cursor-pointer" title={def.label}>
                                    <input
                                        type="radio"
                                        name="icon"
                                        value={key}
                                        bind:group={formIcon}
                                        class="peer sr-only"
                                    />
                                    <span
                                        class="flex size-10 items-center justify-center rounded-xl border bg-muted transition-colors hover:bg-accent peer-checked:border-primary peer-checked:ring-2 peer-checked:ring-primary/40 peer-focus-visible:ring-2 peer-focus-visible:ring-ring"
                                    >
                                        <def.icon
                                            class={cn("size-4", def.color)}
                                        />
                                    </span>
                                </label>
                            {/each}
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Kotak putus-putus memakai ikon bawaan sesuai tipe.
                        </p>
                        <InputError message={errors.icon} />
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
                            data-test="save-kategori-button"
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
            <DialogTitle>Hapus kategori?</DialogTitle>
            <DialogDescription>
                Kategori “{deleting?.nama}” akan dihapus. Tindakan ini tidak
                dapat dibatalkan.
            </DialogDescription>
        </DialogHeader>

        {#if deleting}
            <Form
                {...KategoriBarangController.destroy.form(deleting.id)}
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
                            data-test="confirm-delete-kategori-button"
                        >
                            Hapus
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>
