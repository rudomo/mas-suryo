<script module lang="ts">
    import { index } from "@/routes/master/kondisi";

    export const layout = {
        breadcrumbs: [
            {
                title: "Kondisi Barang",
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
    import Pencil from "@lucide/svelte/icons/pencil";
    import Plus from "@lucide/svelte/icons/plus";
    import Search from "@lucide/svelte/icons/search";
    import Trash from "@lucide/svelte/icons/trash";
    import KondisiController from "@/actions/App/Http/Controllers/Master/KondisiController";
    import AppHead from "@/components/AppHead.svelte";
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
        Table,
        TableBody,
        TableCell,
        TableHead,
        TableHeader,
        TableRow,
    } from "@/components/ui/table";
    import { can } from "@/lib/can";

    type Kondisi = {
        id: number;
        kondisi: string;
        used_count: number;
        is_sistem: boolean;
        in_use: boolean;
    };
    type SortKey = "kondisi" | "used_count";

    let {
        kondisis,
    }: {
        kondisis: Kondisi[];
    } = $props();

    const canCreate = $derived(can("master.create"));
    const canUpdate = $derived(can("master.update"));
    const canDelete = $derived(can("master.delete"));
    const hasRowActions = $derived(canUpdate || canDelete);

    /* ---------- list: search, sort, paginate (all in the browser) ---------- */
    let perPage = $state(10);
    let search = $state("");
    let sortKey = $state<SortKey>("kondisi");
    let sortDir = $state<"asc" | "desc">("asc");
    let currentPage = $state(1);

    const filtered = $derived.by(() => {
        const q = search.trim().toLowerCase();

        return kondisis.filter(
            (k) => !q || k.kondisi.toLowerCase().includes(q),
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

    const usedText = (k: Kondisi) =>
        k.used_count > 0 ? `${k.used_count} perangkat` : "Belum digunakan";

    const emptyText = $derived(
        kondisis.length === 0
            ? "Belum ada kondisi."
            : "Tidak ada kondisi yang cocok.",
    );

    /* ---------- add / edit dialog ---------- */
    let formOpen = $state(false);
    let editing = $state<Kondisi | null>(null);

    function openCreate() {
        editing = null;
        formOpen = true;
    }

    function openEdit(k: Kondisi) {
        editing = k;
        formOpen = true;
    }

    /* ---------- delete dialog ---------- */
    let deleteOpen = $state(false);
    let deleting = $state<Kondisi | null>(null);

    function askDelete(k: Kondisi) {
        deleting = k;
        deleteOpen = true;
    }
</script>

{#snippet rowActions(k: Kondisi)}
    <DropdownMenu>
        <DropdownMenuTrigger>
            {#snippet child({ props })}
                <Button
                    {...props}
                    variant="ghost"
                    size="icon"
                    aria-label="Aksi untuk {k.kondisi}"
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
                    disabled={k.is_sistem}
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
                    disabled={k.is_sistem || k.in_use}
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

<AppHead title="Kondisi Barang" />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Kondisi Barang</h1>
            <p class="text-sm text-muted-foreground">
                Status kondisi fisik perangkat di gudang dan Perangkat Daerah.
            </p>
        </div>
        {#if canCreate}
            <Button onclick={openCreate} data-test="add-kondisi-button">
                <Plus />
                Tambah Kondisi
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
                    placeholder="Cari nama kondisi…"
                    class="h-8 pl-9 text-xs md:text-xs"
                    bind:value={search}
                    oninput={() => (currentPage = 1)}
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
                        {@render sortLabel("Status Kondisi", "kondisi")}
                    </TableHead>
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
                                <span class="font-medium">{k.kondisi}</span>
                                {#if k.is_sistem}
                                    <Badge variant="secondary">Bawaan</Badge>
                                {/if}
                            </div>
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
                            colspan={hasRowActions ? 3 : 2}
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
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold">
                        {k.kondisi}
                        {#if k.is_sistem}
                            <Badge variant="secondary" class="ml-1">
                                Bawaan
                            </Badge>
                        {/if}
                    </p>
                    <p class="text-xs text-muted-foreground">{usedText(k)}</p>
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
                {editing ? "Edit Kondisi" : "Tambah Kondisi"}
            </DialogTitle>
            <DialogDescription>
                Nama kondisi bersifat unik di seluruh sistem.
            </DialogDescription>
        </DialogHeader>

        {#key editing?.id ?? "new"}
            <Form
                {...editing
                    ? KondisiController.update.form(editing.id)
                    : KondisiController.store.form()}
                class="space-y-4"
                options={{ preserveScroll: true }}
                onSuccess={() => (formOpen = false)}
            >
                {#snippet children({ errors, processing })}
                    <div class="grid gap-2">
                        <Label for="kondisi-nama">Nama Kondisi</Label>
                        <Input
                            id="kondisi-nama"
                            name="kondisi"
                            value={editing?.kondisi ?? ""}
                            maxlength={50}
                            required
                            autocomplete="off"
                            placeholder="Contoh: Dalam Perbaikan"
                        />
                        <p class="text-xs text-muted-foreground">
                            Digunakan pada data perangkat gudang, distribusi,
                            BAST, dan log riwayat kondisi.
                        </p>
                        <InputError message={errors.kondisi} />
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
                            data-test="save-kondisi-button"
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
            <DialogTitle>Hapus kondisi?</DialogTitle>
            <DialogDescription>
                Kondisi “{deleting?.kondisi}” akan dihapus. Tindakan ini tidak
                dapat dibatalkan.
            </DialogDescription>
        </DialogHeader>

        {#if deleting}
            <Form
                {...KondisiController.destroy.form(deleting.id)}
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
                            data-test="confirm-delete-kondisi-button"
                        >
                            Hapus
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>
