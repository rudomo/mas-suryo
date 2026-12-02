<script module lang="ts">
    import { index } from "@/routes/perangkat_daerah/pic_invite";

    export const layout = {
        breadcrumbs: [
            {
                title: "Data Undangan PIC",
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Form, router } from "@inertiajs/svelte";
    import ArrowDown from "@lucide/svelte/icons/arrow-down";
    import ArrowUp from "@lucide/svelte/icons/arrow-up";
    import Ban from "@lucide/svelte/icons/ban";
    import CalendarPlus from "@lucide/svelte/icons/calendar-plus";
    import Ellipsis from "@lucide/svelte/icons/ellipsis";
    import Funnel from "@lucide/svelte/icons/funnel";
    import Pencil from "@lucide/svelte/icons/pencil";
    import Plus from "@lucide/svelte/icons/plus";
    import RefreshCw from "@lucide/svelte/icons/refresh-cw";
    import Search from "@lucide/svelte/icons/search";
    import { untrack } from "svelte";
    import PicInviteController from "@/actions/App/Http/Controllers/Pic/PicInviteController";
    import AppHead from "@/components/AppHead.svelte";
    import DataPagination from "@/components/DataPagination.svelte";
    import InputError from "@/components/InputError.svelte";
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

    type SortKey =
        | "perangkat_daerah"
        | "created_at"
        | "valid_until"
        | "creator";
    type Status = "aktif" | "kedaluwarsa" | "disetujui" | "ditolak" | "dicabut";
    type Row = {
        id: number;
        perangkat_daerah_id: number;
        perangkat_daerah_nama: string | null;
        perangkat_daerah_kode: string | null;
        status: Status;
        valid_until: string;
        used_at: string | null;
        created_at: string | null;
        creator_name: string | null;
        pic_nama: string | null;
        can_edit: boolean;
        can_extend: boolean;
        can_reissue: boolean;
        can_revoke: boolean;
    };
    type PdOption = { id: number; nama: string; kode: string | null };

    let {
        invites,
        filters,
        perangkatDaerahs,
    }: {
        invites: {
            data: Row[];
            total: number;
            current_page: number;
            per_page: number;
        };
        filters: {
            q: string;
            sort: SortKey;
            dir: "asc" | "desc";
            status: string;
            perangkat_daerah: string;
        };
        perangkatDaerahs: PdOption[];
    } = $props();

    const canInvite = $derived(can("pic.invite"));
    const canRevoke = $derived(can("pic.revoke_invite"));
    const hasRowActions = $derived(canInvite || canRevoke);

    const STATUS_LABEL: Record<Status, string> = {
        aktif: "Aktif",
        kedaluwarsa: "Kedaluwarsa",
        disetujui: "Disetujui",
        ditolak: "Ditolak",
        dicabut: "Dicabut",
    };
    const STATUS_CLASS: Record<Status, string> = {
        aktif: "bg-emerald-500/15 text-emerald-700 dark:text-emerald-400",
        kedaluwarsa: "bg-amber-500/15 text-amber-700 dark:text-amber-400",
        disetujui: "bg-sky-500/15 text-sky-700 dark:text-sky-400",
        ditolak: "bg-rose-500/15 text-rose-700 dark:text-rose-400",
        dicabut: "bg-muted text-muted-foreground",
    };
    const statusOptions = [
        { value: "", label: "Semua status" },
        ...(Object.keys(STATUS_LABEL) as Status[]).map((s) => ({
            value: s,
            label: STATUS_LABEL[s],
        })),
    ];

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

    const dateFormat = new Intl.DateTimeFormat("id-ID", {
        dateStyle: "medium",
        timeStyle: "short",
    });

    function formatDate(iso: string | null): string {
        return iso ? dateFormat.format(new Date(iso)) : "-";
    }

    /* ---------- list: server-side, the URL holds the state ---------- */
    let search = $state(filters.q);
    let statusFilter = $state(filters.status);
    let pdFilter = $state(filters.perangkat_daerah);
    let sortKey = $state<SortKey>(filters.sort);
    let sortDir = $state<"asc" | "desc">(filters.dir);
    let page = $state(invites.current_page);
    let perPage = $state(invites.per_page);
    let filtersOpen = $state(
        filters.status !== "" || filters.perangkat_daerah !== "",
    );
    let expandedId = $state<number | null>(null);

    const activeFilterCount = $derived(
        (statusFilter !== "" ? 1 : 0) + (pdFilter !== "" ? 1 : 0),
    );
    const hasActiveFilters = $derived(
        activeFilterCount > 0 || search.trim() !== "",
    );

    function apply() {
        const params: Record<string, string | number> = {};

        if (search.trim() !== "") params.q = search.trim();
        if (statusFilter !== "") params.status = statusFilter;
        if (pdFilter !== "") params.perangkat_daerah = pdFilter;
        if (sortKey !== "created_at" || sortDir !== "desc") {
            params.sort = sortKey;
            params.dir = sortDir;
        }
        if (page > 1) params.page = page;
        if (perPage !== 10) params.per_page = perPage;

        router.get(index().url, params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ["invites", "filters"],
        });
    }

    // Page or page size changed (DataPagination binds both): load it.
    $effect(() => {
        if (page !== invites.current_page || perPage !== invites.per_page) {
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
        statusFilter = "";
        pdFilter = "";
        changed();
    }

    function toggleSort(key: SortKey) {
        if (sortKey === key) {
            sortDir = sortDir === "asc" ? "desc" : "asc";
        } else {
            sortKey = key;
            sortDir =
                key === "created_at" || key === "valid_until" ? "desc" : "asc";
        }
        changed();
    }

    const emptyText = $derived(
        hasActiveFilters
            ? "Tidak ada undangan yang cocok."
            : "Belum ada undangan PIC.",
    );

    /* ---------- dialogs ---------- */
    let createOpen = $state(false);

    let editOpen = $state(false);
    let editing = $state<Row | null>(null);
    let editPd = $state("");

    let extendOpen = $state(false);
    let extending = $state<Row | null>(null);

    let reissueOpen = $state(false);
    let reissuing = $state<Row | null>(null);

    let revokeOpen = $state(false);
    let revoking = $state<Row | null>(null);

    function openEdit(row: Row) {
        editing = row;
        editPd = String(row.perangkat_daerah_id);
        editOpen = true;
    }

    function openExtend(row: Row) {
        extending = row;
        extendOpen = true;
    }

    function openReissue(row: Row) {
        reissuing = row;
        reissueOpen = true;
    }

    function openRevoke(row: Row) {
        revoking = row;
        revokeOpen = true;
    }
</script>

{#snippet statusBadge(status: Status)}
    <span
        class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium {STATUS_CLASS[
            status
        ]}"
    >
        {STATUS_LABEL[status]}
    </span>
{/snippet}

{#snippet rowActions(row: Row)}
    <DropdownMenu>
        <DropdownMenuTrigger>
            {#snippet child({ props })}
                <Button
                    {...props}
                    variant="ghost"
                    size="icon"
                    aria-label="Aksi untuk undangan {row.perangkat_daerah_nama ??
                        ''}"
                >
                    <Ellipsis />
                </Button>
            {/snippet}
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="min-w-48 p-2">
            {#if canInvite}
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    disabled={!row.can_edit}
                    onSelect={() => openEdit(row)}
                >
                    <Pencil />
                    Edit
                </DropdownMenuItem>
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    disabled={!row.can_extend}
                    onSelect={() => openExtend(row)}
                >
                    <CalendarPlus />
                    Perpanjang
                </DropdownMenuItem>
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    disabled={!row.can_reissue}
                    onSelect={() => openReissue(row)}
                >
                    <RefreshCw />
                    Terbitkan Ulang
                </DropdownMenuItem>
            {/if}
            {#if canRevoke}
                <DropdownMenuItem
                    variant="destructive"
                    class="gap-2.5 rounded-lg px-3 py-2"
                    disabled={!row.can_revoke}
                    onSelect={() => openRevoke(row)}
                >
                    <Ban />
                    Cabut Undangan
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

<AppHead title="Data Undangan PIC" />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">
                Data Undangan PIC
            </h1>
            <p class="text-sm text-muted-foreground">
                Undangan untuk calon PIC melalui akun Kisara ASN Ponorogo.
            </p>
        </div>
        {#if canInvite}
            <Button
                onclick={() => (createOpen = true)}
                data-test="add-invite-button"
            >
                <Plus />
                Buat Undangan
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
                    placeholder="Cari perangkat daerah atau penerbit…"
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
                aria-controls="invite-filter-drawer"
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
                id="invite-filter-drawer"
                class="mt-3 flex flex-col items-stretch gap-2.5 border-t pt-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-end"
            >
                <SearchableSelect
                    id="invite-filter-status"
                    class="w-full sm:w-48"
                    inputClass="h-8 py-1"
                    placeholder="Semua status"
                    value={statusFilter}
                    options={statusOptions}
                    onchange={(v) => {
                        statusFilter = v;
                        changed();
                    }}
                />
                <SearchableSelect
                    id="invite-filter-pd"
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
                        {@render sortLabel(
                            "Perangkat Daerah",
                            "perangkat_daerah",
                        )}
                    </TableHead>
                    <TableHead>Status</TableHead>
                    <TableHead>
                        {@render sortLabel("Diterbitkan oleh", "creator")}
                    </TableHead>
                    <TableHead>
                        {@render sortLabel("Berlaku hingga", "valid_until")}
                    </TableHead>
                    <TableHead>PIC</TableHead>
                    {#if hasRowActions}
                        <TableHead class="w-16 text-right">
                            <span class="sr-only">Aksi</span>
                        </TableHead>
                    {/if}
                </TableRow>
            </TableHeader>
            <TableBody>
                {#each invites.data as row (row.id)}
                    <TableRow>
                        <TableCell class="max-w-xs whitespace-normal">
                            <div class="leading-snug font-semibold">
                                {row.perangkat_daerah_nama ?? "-"}
                            </div>
                            <div
                                class="font-mono text-xs text-muted-foreground"
                            >
                                {row.perangkat_daerah_kode ?? "-"}
                            </div>
                        </TableCell>
                        <TableCell>{@render statusBadge(row.status)}</TableCell>
                        <TableCell class="whitespace-normal">
                            <div class="leading-snug">
                                {row.creator_name ?? "-"}
                            </div>
                            <div class="text-xs text-muted-foreground">
                                {formatDate(row.created_at)}
                            </div>
                        </TableCell>
                        <TableCell
                            class="text-xs {row.status === 'kedaluwarsa'
                                ? 'text-amber-700 dark:text-amber-400'
                                : ''}"
                        >
                            {formatDate(row.valid_until)}
                        </TableCell>
                        <TableCell class="whitespace-normal">
                            {row.pic_nama ?? "-"}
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
        {#each invites.data as row (row.id)}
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
                                {row.perangkat_daerah_nama ?? "-"}
                            </p>
                            <div
                                class="mt-1.5 flex flex-wrap items-center gap-2"
                            >
                                {@render statusBadge(row.status)}
                                <span class="text-xs text-muted-foreground">
                                    s.d. {formatDate(row.valid_until)}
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
                            <dt class="text-muted-foreground">Kode PD</dt>
                            <dd class="font-mono font-medium">
                                {row.perangkat_daerah_kode ?? "-"}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">
                                Diterbitkan oleh
                            </dt>
                            <dd class="font-medium">
                                {row.creator_name ?? "-"}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">Dibuat</dt>
                            <dd class="font-medium">
                                {formatDate(row.created_at)}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">PIC</dt>
                            <dd class="font-medium">{row.pic_nama ?? "-"}</dd>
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

    <DataPagination total={invites.total} bind:page bind:perPage />
</div>

<!-- Create invite and one-time link (shared components) -->
<InviteCreateDialog
    bind:open={createOpen}
    {perangkatDaerahs}
    initialPd={pdFilter}
/>
<InviteLinkDialog />

<!-- Edit perangkat daerah of an active invite -->
<Dialog bind:open={editOpen}>
    <DialogContent class="sm:max-w-lg">
        <DialogHeader>
            <DialogTitle>Edit Perangkat Daerah</DialogTitle>
            <DialogDescription>
                Hanya undangan yang masih aktif yang dapat diubah. Link tetap
                sama.
            </DialogDescription>
        </DialogHeader>

        {#if editing}
            {@const target = editing}
            {#key target.id}
                <Form
                    {...PicInviteController.update.form(target.id)}
                    class="space-y-4"
                    options={{ preserveScroll: true }}
                    onSuccess={() => (editOpen = false)}
                >
                    {#snippet children({ errors, processing })}
                        <div class="grid gap-2">
                            <Label for="edit-invite-pd">Perangkat Daerah</Label>
                            <SearchableSelect
                                id="edit-invite-pd"
                                name="perangkat_daerah_id"
                                bind:value={editPd}
                                options={pdOptions}
                                placeholder="Cari perangkat daerah…"
                                required
                            />
                            <InputError message={errors.perangkat_daerah_id} />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onclick={() => (editOpen = false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={processing}>
                                Simpan
                            </Button>
                        </DialogFooter>
                    {/snippet}
                </Form>
            {/key}
        {/if}
    </DialogContent>
</Dialog>

<!-- Extend -->
<Dialog bind:open={extendOpen}>
    <DialogContent class="sm:max-w-md">
        <DialogHeader>
            <DialogTitle>Perpanjang Undangan</DialogTitle>
            <DialogDescription>
                Link tidak berubah. Masa berlaku dihitung dari sekarang.
            </DialogDescription>
        </DialogHeader>

        {#if extending}
            {@const target = extending}
            {#key target.id}
                <Form
                    {...PicInviteController.extend.form(target.id)}
                    class="space-y-4"
                    options={{ preserveScroll: true }}
                    onSuccess={() => (extendOpen = false)}
                >
                    {#snippet children({ errors, processing })}
                        <div class="grid gap-2">
                            <Label for="extend-days">Berlaku untuk</Label>
                            <div class="flex items-center gap-2">
                                <Input
                                    id="extend-days"
                                    name="days"
                                    type="number"
                                    min={1}
                                    max={7}
                                    value="3"
                                    inputmode="numeric"
                                    class="w-24"
                                />
                                <span class="text-sm text-muted-foreground">
                                    hari
                                </span>
                            </div>
                            <InputError message={errors.days} />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onclick={() => (extendOpen = false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={processing}>
                                Perpanjang
                            </Button>
                        </DialogFooter>
                    {/snippet}
                </Form>
            {/key}
        {/if}
    </DialogContent>
</Dialog>

<!-- Reissue -->
<Dialog bind:open={reissueOpen}>
    <DialogContent class="sm:max-w-md">
        <DialogHeader>
            <DialogTitle>Terbitkan Ulang Link?</DialogTitle>
            <DialogDescription>
                Link lama langsung tidak berlaku. Link baru dan QR hanya
                ditampilkan sekali setelah ini.
            </DialogDescription>
        </DialogHeader>

        {#if reissuing}
            {@const target = reissuing}
            {#key target.id}
                <Form
                    {...PicInviteController.reissue.form(target.id)}
                    class="space-y-4"
                    options={{ preserveScroll: true }}
                    onSuccess={() => (reissueOpen = false)}
                >
                    {#snippet children({ errors, processing })}
                        <p class="text-sm text-muted-foreground">
                            {target.perangkat_daerah_nama ?? ""}
                        </p>

                        <div class="grid gap-2">
                            <Label for="reissue-days">Berlaku untuk</Label>
                            <div class="flex items-center gap-2">
                                <Input
                                    id="reissue-days"
                                    name="days"
                                    type="number"
                                    min={1}
                                    max={7}
                                    value="3"
                                    inputmode="numeric"
                                    class="w-24"
                                />
                                <span class="text-sm text-muted-foreground">
                                    hari
                                </span>
                            </div>
                            <InputError message={errors.days} />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onclick={() => (reissueOpen = false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={processing}>
                                Terbitkan Ulang
                            </Button>
                        </DialogFooter>
                    {/snippet}
                </Form>
            {/key}
        {/if}
    </DialogContent>
</Dialog>

<!-- Revoke -->
<Dialog bind:open={revokeOpen}>
    <DialogContent class="sm:max-w-md">
        <DialogHeader>
            <DialogTitle>Cabut Undangan?</DialogTitle>
            <DialogDescription>
                Undangan untuk “{revoking?.perangkat_daerah_nama ?? ""}” akan
                dicabut dan linknya tidak dapat dipakai lagi.
            </DialogDescription>
        </DialogHeader>

        {#if revoking}
            <Form
                {...PicInviteController.revoke.form(revoking.id)}
                options={{ preserveScroll: true }}
                onSuccess={() => (revokeOpen = false)}
            >
                {#snippet children({ processing })}
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onclick={() => (revokeOpen = false)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            variant="destructive"
                            disabled={processing}
                        >
                            Cabut
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>
