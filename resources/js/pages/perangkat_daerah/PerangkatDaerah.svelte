<script module lang="ts">
    import { index } from "@/routes/perangkat_daerah";

    export const layout = {
        breadcrumbs: [
            {
                title: "Data Perangkat Daerah",
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Form, Link, router } from "@inertiajs/svelte";
    import ArrowDown from "@lucide/svelte/icons/arrow-down";
    import ArrowUp from "@lucide/svelte/icons/arrow-up";
    import Ellipsis from "@lucide/svelte/icons/ellipsis";
    import Pencil from "@lucide/svelte/icons/pencil";
    import Plus from "@lucide/svelte/icons/plus";
    import Search from "@lucide/svelte/icons/search";
    import Trash from "@lucide/svelte/icons/trash";
    import UserPlus from "@lucide/svelte/icons/user-plus";
    import Users from "@lucide/svelte/icons/users";
    import { untrack } from "svelte";
    import PerangkatDaerahController from "@/actions/App/Http/Controllers/PerangkatDaerah/PerangkatDaerahController";
    import AppHead from "@/components/AppHead.svelte";
    import DataPagination from "@/components/DataPagination.svelte";
    import InputError from "@/components/InputError.svelte";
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
        Table,
        TableBody,
        TableCell,
        TableHead,
        TableHeader,
        TableRow,
    } from "@/components/ui/table";
    import { Textarea } from "@/components/ui/textarea";
    import { can } from "@/lib/can";
    import { index as picIndex } from "@/routes/perangkat_daerah/pic";

    type SortKey = "nama" | "alamat" | "pics_count" | "barangs_count";
    type Row = {
        id: number;
        kode_perangkat_daerah: string | null;
        kode_surat: string | null;
        nama: string;
        alamat: string | null;
        pics_count: number;
        barangs_count: number;
        can_delete: boolean;
        website: string | null;
        email: string | null;
        telepon: string | null;
    };

    let {
        perangkatDaerahs,
        filters,
    }: {
        perangkatDaerahs: {
            data: Row[];
            total: number;
            current_page: number;
            per_page: number;
        };
        filters: { q: string; sort: SortKey; dir: "asc" | "desc" };
    } = $props();

    const canCreate = $derived(can("perangkat_daerah.create"));
    const canUpdate = $derived(can("perangkat_daerah.update"));
    const canDelete = $derived(can("perangkat_daerah.delete"));
    const canViewPic = $derived(can("pic.view"));
    const canAddPic = $derived(can("pic.invite"));
    const hasRowActions = $derived(
        canUpdate || canDelete || canViewPic || canAddPic,
    );

    /* ---------- list: server-side, the URL holds the state ---------- */
    let search = $state(filters.q);
    let sortKey = $state<SortKey>(filters.sort);
    let sortDir = $state<"asc" | "desc">(filters.dir);
    let page = $state(perangkatDaerahs.current_page);
    let perPage = $state(perangkatDaerahs.per_page);
    let expandedId = $state<number | null>(null);

    function apply() {
        const params: Record<string, string | number> = {};

        if (search.trim() !== "") params.q = search.trim();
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
            only: ["perangkatDaerahs", "filters"],
        });
    }

    $effect(() => {
        if (
            page !== perangkatDaerahs.current_page ||
            perPage !== perangkatDaerahs.per_page
        ) {
            untrack(apply);
        }
    });

    function changed() {
        if (page !== 1) {
            page = 1;
        } else {
            apply();
        }
    }

    let searchTimer: ReturnType<typeof setTimeout> | undefined;

    function onSearchInput() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(changed, 300);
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

    const emptyText = $derived(
        search.trim() !== ""
            ? "Tidak ada perangkat daerah yang cocok."
            : "Belum ada perangkat daerah.",
    );

    /* ---------- add / edit dialog ---------- */
    let formOpen = $state(false);
    let editing = $state<Row | null>(null);

    function openCreate() {
        editing = null;
        formOpen = true;
    }

    function openEdit(row: Row) {
        editing = row;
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

{#snippet countBadge(value: number)}
    <span
        class="inline-flex min-w-7 items-center justify-center rounded-full bg-muted px-2 py-0.5 font-mono text-xs font-semibold"
    >
        {value}
    </span>
{/snippet}

{#snippet picBadge(row: Row)}
    {#if canViewPic}
        <Link
            href={picIndex({ query: { perangkat_daerah: row.id } }).url}
            class="rounded-full focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            aria-label="Lihat PIC {row.nama}"
        >
            {@render countBadge(row.pics_count)}
        </Link>
    {:else}
        {@render countBadge(row.pics_count)}
    {/if}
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
            {#if canViewPic}
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    onSelect={() =>
                        router.get(
                            picIndex({ query: { perangkat_daerah: row.id } })
                                .url,
                        )}
                >
                    <Users />
                    Lihat PIC
                </DropdownMenuItem>
            {/if}
            {#if canAddPic}
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    onSelect={() =>
                        router.get(
                            picIndex({
                                query: { perangkat_daerah: row.id, undang: 1 },
                            }).url,
                        )}
                >
                    <UserPlus />
                    Undang PIC
                </DropdownMenuItem>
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

<AppHead title="Data Perangkat Daerah" />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">
                Data Perangkat Daerah
            </h1>
            <p class="text-sm text-muted-foreground">
                Daftar OPD, jumlah PIC terdaftar, dan perangkat jaringan
                terdistribusi.
            </p>
        </div>
        {#if canCreate}
            <Button
                onclick={openCreate}
                data-test="add-perangkat-daerah-button"
            >
                <Plus />
                Tambah Perangkat Daerah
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
                    placeholder="Cari kode, nama perangkat daerah, atau alamat…"
                    class="h-8 pl-9 text-xs md:text-xs"
                    bind:value={search}
                    oninput={onSearchInput}
                />
            </div>
        </div>
    </div>

    <!-- Desktop table -->
    <div
        class="hidden overflow-hidden rounded-2xl border bg-card shadow-xs md:block"
    >
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>
                        {@render sortLabel("Perangkat Daerah", "nama")}
                    </TableHead>
                    <TableHead>
                        {@render sortLabel("Alamat", "alamat")}
                    </TableHead>
                    <TableHead>
                        {@render sortLabel("PIC", "pics_count")}
                    </TableHead>
                    <TableHead>
                        {@render sortLabel("Perangkat", "barangs_count")}
                    </TableHead>
                    {#if hasRowActions}
                        <TableHead class="w-16 text-right">
                            <span class="sr-only">Aksi</span>
                        </TableHead>
                    {/if}
                </TableRow>
            </TableHeader>
            <TableBody>
                {#each perangkatDaerahs.data as row (row.id)}
                    <TableRow>
                        <TableCell>
                            <div class="leading-snug font-semibold">
                                {row.nama}
                            </div>
                            <div
                                class="font-mono text-xs text-muted-foreground"
                            >
                                {row.kode_perangkat_daerah ?? "-"}
                            </div>
                        </TableCell>
                        <TableCell class="max-w-md whitespace-normal">
                            {row.alamat ?? "-"}
                        </TableCell>
                        <TableCell>{@render picBadge(row)}</TableCell>
                        <TableCell>
                            {@render countBadge(row.barangs_count)}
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
                            colspan={hasRowActions ? 5 : 4}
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
        {#each perangkatDaerahs.data as row (row.id)}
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
                            <p class="font-mono text-xs text-muted-foreground">
                                {row.kode_perangkat_daerah ?? "-"}
                            </p>
                            <div
                                class="mt-2 flex flex-wrap items-center gap-3 text-xs"
                            >
                                <span class="flex items-center gap-1.5">
                                    PIC {@render countBadge(row.pics_count)}
                                </span>
                                <span class="flex items-center gap-1.5">
                                    Perangkat {@render countBadge(
                                        row.barangs_count,
                                    )}
                                </span>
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
                            <dt class="text-muted-foreground">Kode Surat</dt>
                            <dd class="font-mono font-medium">
                                {row.kode_surat ?? "-"}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">Alamat</dt>
                            <dd class="font-medium">{row.alamat ?? "-"}</dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">Website</dt>
                            <dd class="font-medium [overflow-wrap:anywhere]">
                                {row.website ?? "-"}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">Email</dt>
                            <dd class="font-medium [overflow-wrap:anywhere]">
                                {row.email ?? "-"}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">Telepon</dt>
                            <dd class="font-medium">{row.telepon ?? "-"}</dd>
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

    <DataPagination total={perangkatDaerahs.total} bind:page bind:perPage />
</div>

<!-- Add / edit dialog -->
<!-- Add / edit dialog -->
<Dialog bind:open={formOpen}>
    <DialogContent
        class="max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)] sm:max-w-lg"
    >
        <DialogHeader>
            <DialogTitle>
                {editing ? "Edit Perangkat Daerah" : "Tambah Perangkat Daerah"}
            </DialogTitle>
            <DialogDescription>
                {editing
                    ? "Ubah data instansi / OPD."
                    : "Tambahkan data instansi / OPD baru ke dalam sistem."}
            </DialogDescription>
        </DialogHeader>

        {#key editing?.id ?? "new"}
            <Form
                {...editing
                    ? PerangkatDaerahController.update.form(editing.id)
                    : PerangkatDaerahController.store.form()}
                class="flex min-h-0 flex-col gap-4"
                options={{ preserveScroll: true }}
                onSuccess={() => (formOpen = false)}
            >
                {#snippet children({ errors, processing })}
                    <!-- Only this body scrolls; the header above and the footer below stay put. -->
                    <div
                        class="-m-1 min-h-0 flex-1 space-y-4 overflow-y-auto p-1"
                    >
                        <div class="grid gap-2">
                            <Label for="pd-nama">Nama Perangkat Daerah</Label>
                            <Input
                                id="pd-nama"
                                name="nama"
                                value={editing?.nama ?? ""}
                                maxlength={150}
                                required
                                autocomplete="off"
                            />
                            <InputError message={errors.nama} />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid content-start gap-2">
                                <Label for="pd-kode">
                                    Singkatan Perangkat Daerah
                                </Label>
                                <Input
                                    id="pd-kode"
                                    name="kode_perangkat_daerah"
                                    value={editing?.kode_perangkat_daerah ?? ""}
                                    maxlength={30}
                                    required
                                    autocomplete="off"
                                    class="font-mono"
                                    placeholder="Dindik, kominfo"
                                />
                                <InputError
                                    message={errors.kode_perangkat_daerah}
                                />
                            </div>
                            <div class="grid content-start gap-2">
                                <Label for="pd-kode-surat">
                                    Kode Surat (opsional)
                                </Label>
                                <Input
                                    id="pd-kode-surat"
                                    name="kode_surat"
                                    value={editing?.kode_surat ?? ""}
                                    maxlength={30}
                                    autocomplete="off"
                                    placeholder="405.10"
                                    class="font-mono"
                                />
                                <InputError message={errors.kode_surat} />
                            </div>
                            <!-- <p
                                class="text-xs text-muted-foreground sm:col-span-2"
                            >
                                Kode Surat, contoh: 405.10 atau 405.21.1.1.
                                Dipakai pada nomor surat kehilangan; tanpa kode
                                ini surat kehilangan tidak bisa dibuat.
                            </p> -->
                        </div>

                        <div class="grid gap-2">
                            <Label for="pd-alamat">Alamat</Label>
                            <Textarea
                                id="pd-alamat"
                                name="alamat"
                                value={editing?.alamat ?? ""}
                                maxlength={1000}
                                rows={3}
                                required
                            />
                            <InputError message={errors.alamat} />
                        </div>

                        <div class="grid gap-2">
                            <Label for="pd-website">Website (opsional)</Label>
                            <Input
                                id="pd-website"
                                name="website"
                                value={editing?.website ?? ""}
                                maxlength={255}
                                autocomplete="off"
                                placeholder="dinas.ponorogo.go.id"
                            />
                            <!-- <p class="text-xs text-muted-foreground">
                                Tulis tanpa https://. Hanya dicetak pada surat,
                                tidak ditampilkan sebagai tautan.
                            </p> -->
                            <InputError message={errors.website} />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid content-start gap-2">
                                <Label for="pd-email">Email (opsional)</Label>
                                <Input
                                    id="pd-email"
                                    name="email"
                                    type="email"
                                    value={editing?.email ?? ""}
                                    maxlength={255}
                                    autocomplete="off"
                                    placeholder="dinas@ponorogo.go.id"
                                />
                                <InputError message={errors.email} />
                            </div>
                            <div class="grid content-start gap-2">
                                <Label for="pd-telepon">
                                    Telepon (opsional)
                                </Label>
                                <Input
                                    id="pd-telepon"
                                    name="telepon"
                                    type="tel"
                                    value={editing?.telepon ?? ""}
                                    maxlength={30}
                                    autocomplete="off"
                                    placeholder="0352-480000"
                                />
                                <InputError message={errors.telepon} />
                            </div>
                        </div>
                    </div>

                    <DialogFooter class="shrink-0">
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
                            data-test="save-perangkat-daerah-button"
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
            <DialogTitle>Hapus perangkat daerah?</DialogTitle>
            <DialogDescription>
                “{deleting?.nama}” akan dihapus. Tindakan ini tidak dapat
                dibatalkan.
            </DialogDescription>
        </DialogHeader>

        {#if deleting}
            <Form
                {...PerangkatDaerahController.destroy.form(deleting.id)}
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
                            data-test="confirm-delete-perangkat-daerah-button"
                        >
                            Hapus
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>
