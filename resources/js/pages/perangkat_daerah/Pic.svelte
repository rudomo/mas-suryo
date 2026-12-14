<script module lang="ts">
    import { index } from "@/routes/perangkat_daerah/pic";

    export const layout = {
        breadcrumbs: [
            {
                title: "Data PIC",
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
    import Plus from "@lucide/svelte/icons/plus";
    import Search from "@lucide/svelte/icons/search";
    import Trash from "@lucide/svelte/icons/trash";
    import { untrack } from "svelte";
    import PicController from "@/actions/App/Http/Controllers/Pic/PicController";
    import AppHead from "@/components/AppHead.svelte";
    import DataPagination from "@/components/DataPagination.svelte";
    import InviteCreateDialog from "@/components/InviteCreateDialog.svelte";
    import InviteLinkDialog from "@/components/InviteLinkDialog.svelte";
    import SearchableSelect from "@/components/SearchableSelect.svelte";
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
    import {
        Table,
        TableBody,
        TableCell,
        TableHead,
        TableHeader,
        TableRow,
    } from "@/components/ui/table";
    import { can } from "@/lib/can";
    import MessageCircle from "@lucide/svelte/icons/message-circle";
    import { index as inviteIndex } from "@/routes/perangkat_daerah/pic_invite";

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

    function formatTanggal(iso: string | null): string {
        if (!iso) {
            return "";
        }

        return new Date(iso).toLocaleDateString("id-ID", {
            day: "numeric",
            month: "short",
            year: "numeric",
        });
    }

    type SortKey = "nama" | "telp" | "jabatan" | "perangkat_daerah";
    type StatusFilter = "" | "aktif" | "nonaktif";
    type Row = {
        id: number;
        nama: string | null;
        nip: string | null;
        telp: string | null;
        jabatan: string | null;
        unit: string | null;
        perangkat_daerah_id: number;
        perangkat_daerah_nama: string | null;
        perangkat_daerah_kode: string | null;
        status: "aktif" | "nonaktif";
        nonaktif_sejak: string | null;
        can_delete: boolean;
    };
    type PdOption = { id: number; nama: string; kode: string | null };

    let {
        pics,
        filters,
        perangkatDaerahs,
        undang,
    }: {
        pics: {
            data: Row[];
            total: number;
            current_page: number;
            per_page: number;
        };
        filters: {
            q: string;
            sort: SortKey;
            dir: "asc" | "desc";
            perangkat_daerah: string;
            status: StatusFilter;
        };
        perangkatDaerahs: PdOption[];
        undang: boolean;
    } = $props();

    const canInvite = $derived(can("pic.invite"));
    const canDelete = $derived(can("pic.delete"));
    const hasRowActions = $derived(canDelete);

    const pdOptions = $derived(
        perangkatDaerahs.map((pd) => ({
            value: String(pd.id),
            label: pd.nama,
            hint: pd.kode,
        })),
    );
    const pdFilterOptions = $derived([
        { value: "", label: "Semua perangkat daerah" },
        ...pdOptions,
    ]);
    const statusOptions = [
        { value: "", label: "Semua status" },
        { value: "aktif", label: "Aktif" },
        { value: "nonaktif", label: "Non-aktif" },
    ];

    /* ---------- list: server-side, the URL holds the state ---------- */
    let search = $state(filters.q);
    let pdFilter = $state(filters.perangkat_daerah);
    let statusFilter = $state<StatusFilter>(filters.status);
    let sortKey = $state<SortKey>(filters.sort);
    let sortDir = $state<"asc" | "desc">(filters.dir);
    let page = $state(pics.current_page);
    let perPage = $state(pics.per_page);
    let filtersOpen = $state(
        filters.perangkat_daerah !== "" || filters.status !== "",
    );
    let expandedId = $state<number | null>(null);

    const activeFilterCount = $derived(
        (pdFilter !== "" ? 1 : 0) + (statusFilter !== "" ? 1 : 0),
    );
    const hasActiveFilters = $derived(
        activeFilterCount > 0 || search.trim() !== "",
    );

    function apply() {
        const params: Record<string, string | number> = {};

        if (search.trim() !== "") params.q = search.trim();
        if (pdFilter !== "") params.perangkat_daerah = pdFilter;
        if (statusFilter !== "") params.status = statusFilter;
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
            only: ["pics", "filters"],
        });
    }

    // Page or page size changed (DataPagination binds both): load it.
    $effect(() => {
        if (page !== pics.current_page || perPage !== pics.per_page) {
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
        pdFilter = "";
        statusFilter = "";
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

    const emptyText = $derived(
        hasActiveFilters
            ? "Tidak ada PIC yang cocok."
            : "Belum ada PIC terdaftar.",
    );

    /* ---------- invite dialog ---------- */
    // "Undang PIC" from the Perangkat Daerah page opens it with that PD preselected.
    let inviteOpen = $state(undang && can("pic.invite"));

    /* ---------- delete dialog ---------- */
    let deleteOpen = $state(false);
    let deleting = $state<Row | null>(null);

    function askDelete(row: Row) {
        deleting = row;
        deleteOpen = true;
    }
</script>

{#snippet namaCell(row: Row)}
    {#if row.nama}
        <div class="leading-snug font-semibold">{row.nama}</div>
    {:else}
        <div class="leading-snug text-muted-foreground italic">
            (Tanpa akun)
        </div>
    {/if}
    <div class="font-mono text-xs text-muted-foreground">
        {row.nip ?? "-"}
    </div>
{/snippet}

{#snippet statusCell(row: Row)}
    {#if row.status === "aktif"}
        <span
            class="inline-flex rounded-full bg-emerald-500/15 px-2 py-0.5 text-xs font-medium text-emerald-700 dark:text-emerald-400"
        >
            Aktif
        </span>
    {:else}
        <span
            class="inline-flex rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground"
        >
            Non-aktif
        </span>
        {#if row.nonaktif_sejak}
            <div class="mt-1 text-xs text-muted-foreground">
                sejak {formatTanggal(row.nonaktif_sejak)}
            </div>
        {/if}
    {/if}
{/snippet}

{#snippet rowActions(row: Row)}
    {#if row.status === "aktif"}
        <DropdownMenu>
            <DropdownMenuTrigger>
                {#snippet child({ props })}
                    <Button
                        {...props}
                        variant="ghost"
                        size="icon"
                        aria-label="Aksi untuk {row.nama ?? 'PIC'}"
                    >
                        <Ellipsis />
                    </Button>
                {/snippet}
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="end"
                class="w-max max-w-[220px] min-w-0 p-2"
            >
                {#if canDelete}
                    <DropdownMenuItem
                        variant="destructive"
                        class="gap-2.5 rounded-lg px-3 py-2"
                        disabled={!row.can_delete}
                        onSelect={() => askDelete(row)}
                    >
                        <Trash />
                        Hapus PIC
                    </DropdownMenuItem>
                {/if}
            </DropdownMenuContent>
        </DropdownMenu>
    {/if}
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

<AppHead title="Data PIC" />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Data PIC</h1>
            <p class="text-sm text-muted-foreground">
                Penanggung jawab perangkat di setiap perangkat daerah, termasuk
                riwayat PIC yang sudah tidak aktif.
            </p>
        </div>
        {#if canInvite}
            <div class="flex flex-wrap gap-2">
                <!-- <Button
                    variant="outline"
                    onclick={() => router.get(inviteIndex().url)}
                >
                    Data Undangan
                </Button> -->
                <Button
                    onclick={() => (inviteOpen = true)}
                    data-test="add-pic-button"
                >
                    <Plus />
                    Buat Undangan
                </Button>
            </div>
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
                    placeholder="Cari nama, NIP, telp, jabatan, atau perangkat daerah…"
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
                aria-controls="pic-filter-drawer"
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
                id="pic-filter-drawer"
                class="mt-3 flex flex-col items-stretch gap-2.5 border-t pt-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-end"
            >
                <SearchableSelect
                    id="pic-filter-pd"
                    class="w-full sm:w-96"
                    inputClass="h-8 py-1"
                    placeholder="Semua perangkat daerah"
                    value={pdFilter}
                    options={pdFilterOptions}
                    onchange={(v) => {
                        pdFilter = v;
                        changed();
                    }}
                />

                <SearchableSelect
                    id="pic-filter-status"
                    class="w-full sm:w-48"
                    inputClass="h-8 py-1"
                    placeholder="Semua status"
                    value={statusFilter}
                    options={statusOptions}
                    onchange={(v) => {
                        statusFilter = v as StatusFilter;
                        changed();
                    }}
                />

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
                    <TableHead>
                        {@render sortLabel(
                            "Perangkat Daerah",
                            "perangkat_daerah",
                        )}
                    </TableHead>
                    <TableHead>
                        {@render sortLabel("Nomor Telp", "telp")}
                    </TableHead>
                    <TableHead>
                        {@render sortLabel("Jabatan", "jabatan")}
                    </TableHead>
                    <TableHead class="uppercase">Status</TableHead>
                    {#if hasRowActions}
                        <TableHead class="w-16 text-right">
                            <span class="sr-only">Aksi</span>
                        </TableHead>
                    {/if}
                </TableRow>
            </TableHeader>
            <TableBody>
                {#each pics.data as row (row.id)}
                    <TableRow
                        class={row.status === "nonaktif"
                            ? "text-muted-foreground"
                            : ""}
                    >
                        <TableCell>{@render namaCell(row)}</TableCell>
                        <TableCell class="max-w-xs whitespace-normal">
                            <div class="leading-snug font-medium">
                                {row.perangkat_daerah_nama ?? "-"}
                            </div>
                            <div
                                class="font-mono text-xs text-muted-foreground"
                            >
                                {row.perangkat_daerah_kode ?? "-"}
                            </div>
                        </TableCell>
                        <TableCell class="font-mono text-xs">
                            {@const wa = waNumber(row.telp)}
                            {#if wa}
                                <a
                                    href="https://wa.me/{wa}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 hover:underline"
                                    aria-label="Buka WhatsApp {row.telp}"
                                >
                                    <MessageCircle
                                        class={[
                                            "size-3.5 shrink-0",
                                            row.status === "aktif"
                                                ? "text-emerald-600 dark:text-emerald-400"
                                                : "text-muted-foreground",
                                        ]}
                                    />
                                    {row.telp}
                                </a>
                            {:else}
                                {row.telp ?? "-"}
                            {/if}
                        </TableCell>
                        <TableCell class="whitespace-normal">
                            <div>{row.jabatan ?? "-"}</div>
                            <!-- {#if row.unit}
                                <div class="text-xs text-muted-foreground">
                                    {row.unit}
                                </div>
                            {/if} -->
                        </TableCell>
                        <TableCell>{@render statusCell(row)}</TableCell>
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
        {#each pics.data as row (row.id)}
            <div
                class={[
                    "rounded-2xl border bg-card p-3 shadow-xs",
                    row.status === "nonaktif" && "text-muted-foreground",
                ]}
            >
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
                            {#if row.nama}
                                <p class="text-sm leading-snug font-semibold">
                                    {row.nama}
                                </p>
                            {:else}
                                <p
                                    class="text-sm leading-snug text-muted-foreground italic"
                                >
                                    (Tanpa akun)
                                </p>
                            {/if}
                            <p class="font-mono text-xs text-muted-foreground">
                                {row.nip ?? "-"}
                            </p>
                            <p class="mt-2 text-xs leading-snug">
                                {row.perangkat_daerah_nama ?? "-"}
                            </p>
                            <div class="mt-2">
                                {@render statusCell(row)}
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
                            <dt class="text-muted-foreground">Kode PD</dt>
                            <dd class="font-mono font-medium">
                                {row.perangkat_daerah_kode ?? "-"}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">Nomor Telp</dt>
                            <dd class="font-mono font-medium">
                                {#if waNumber(row.telp)}
                                    <a
                                        href="https://wa.me/{waNumber(
                                            row.telp,
                                        )}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1.5 hover:underline"
                                        aria-label="Buka WhatsApp {row.telp}"
                                    >
                                        <MessageCircle
                                            class={[
                                                "size-3.5 shrink-0",
                                                row.status === "aktif"
                                                    ? "text-emerald-600 dark:text-emerald-400"
                                                    : "text-muted-foreground",
                                            ]}
                                        />
                                        {row.telp}
                                    </a>
                                {:else}
                                    {row.telp ?? "-"}
                                {/if}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">Jabatan</dt>
                            <dd class="font-medium">{row.jabatan ?? "-"}</dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">Unit</dt>
                            <dd class="font-medium">{row.unit ?? "-"}</dd>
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

    <DataPagination total={pics.total} bind:page bind:perPage />
</div>

<!-- Invite dialogs (shared with the Data Undangan page) -->
<InviteCreateDialog
    bind:open={inviteOpen}
    {perangkatDaerahs}
    initialPd={pdFilter}
/>
<InviteLinkDialog />

<!-- Delete confirmation -->
<Dialog bind:open={deleteOpen}>
    <DialogContent class="sm:max-w-md">
        <DialogHeader>
            <DialogTitle>Hapus PIC?</DialogTitle>
            <DialogDescription>
                “{deleting?.nama ?? "PIC tanpa akun"}” akan dihapus. Tindakan
                ini tidak dapat dibatalkan.
            </DialogDescription>
        </DialogHeader>

        {#if deleting}
            <Form
                {...PicController.destroy.form(deleting.id)}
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
                            data-test="confirm-delete-pic-button"
                        >
                            Hapus
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>
