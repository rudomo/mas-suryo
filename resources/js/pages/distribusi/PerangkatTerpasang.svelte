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
    import { untrack } from "svelte";
    import AppHead from "@/components/AppHead.svelte";
    import CategoryIcon from "@/components/CategoryIcon.svelte";
    import DataPagination from "@/components/DataPagination.svelte";
    import KondisiBadge from "@/components/KondisiBadge.svelte";
    import {
        Table,
        TableBody,
        TableCell,
        TableHead,
        TableHeader,
        TableRow,
    } from "@/components/ui/table";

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
        lokasi_penempatan: string;
        pic_nama: string;
        pic_telp: string | null;
        tanggal_serah: string | null;
        bast_id: number;
        nomor_bast: string;
    };

    let {
        stays,
        filters,
    }: {
        stays: {
            data: Stay[];
            total: number;
            current_page: number;
            per_page: number;
        };
        filters: {
            sort: SortKey;
            dir: "asc" | "desc";
        };
    } = $props();

    /* ---------- list: everything is done on the server, the URL holds the state ---------- */
    let sortKey = $state<SortKey>(filters.sort);
    let sortDir = $state<"asc" | "desc">(filters.dir);
    let page = $state(stays.current_page);
    let perPage = $state(stays.per_page);
    let expandedId = $state<number | null>(null);

    function apply() {
        const params: Record<string, string | number> = {};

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

    // The sort changed: back to page 1 and reload.
    function changed() {
        if (page !== 1) {
            page = 1; // the effect above performs the visit
        } else {
            apply();
        }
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

    const emptyText = "Belum ada perangkat yang terpasang di perangkat daerah.";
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

<AppHead title="Perangkat Terpasang" />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div>
        <h1 class="text-xl font-semibold tracking-tight">
            Perangkat Terpasang
        </h1>
        <p class="text-sm text-muted-foreground">
            Perangkat yang sedang berada di perangkat daerah.
        </p>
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
                        {@render sortLabel("Perangkat Daerah", "pd")}
                    </TableHead>
                    <TableHead>
                        {@render sortLabel("PIC", "pic")}
                    </TableHead>
                    <TableHead>Serial / Kode</TableHead>
                    <TableHead>
                        {@render sortLabel("Kondisi", "kondisi")}
                    </TableHead>
                    <TableHead>
                        {@render sortLabel("Tanggal Serah", "tanggal")}
                    </TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {#each stays.data as row (row.id)}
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
                            <div class="leading-snug font-medium">
                                {row.perangkat_daerah_nama}
                            </div>
                            <div class="text-xs text-muted-foreground">
                                {row.lokasi_penempatan}
                            </div>
                        </TableCell>
                        <TableCell>
                            <div class="leading-snug font-medium">
                                {row.pic_nama}
                            </div>
                            <div class="text-xs">
                                {@render phone(row.pic_telp)}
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
                        <TableCell>
                            <KondisiBadge nama={row.kondisi_nama} />
                        </TableCell>
                        <TableCell>
                            {formatTanggal(row.tanggal_serah)}
                        </TableCell>
                    </TableRow>
                {:else}
                    <TableRow>
                        <TableCell
                            colspan={6}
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
        {#each stays.data as row (row.id)}
            <div class="rounded-2xl border bg-card p-3 shadow-xs">
                <button
                    type="button"
                    class="flex w-full min-w-0 items-start gap-3 text-left"
                    aria-expanded={expandedId === row.id}
                    onclick={() =>
                        (expandedId = expandedId === row.id ? null : row.id)}
                >
                    <div class="min-w-0 flex-1">
                        <p class="text-sm leading-snug font-semibold">
                            {row.nama}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {row.kategori_nama}
                        </p>
                        <p class="mt-2 text-xs leading-snug font-medium">
                            {row.perangkat_daerah_nama}
                        </p>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <span class="text-xs text-muted-foreground">
                                {row.lokasi_penempatan}
                            </span>
                            <KondisiBadge nama={row.kondisi_nama} />
                        </div>
                    </div>
                </button>

                {#if expandedId === row.id}
                    <dl class="mt-3 grid gap-2.5 border-t pt-3 text-xs">
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">PIC</dt>
                            <dd class="font-medium">{row.pic_nama}</dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">Telepon PIC</dt>
                            <dd class="font-medium">
                                {@render phone(row.pic_telp)}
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
                            <dt class="text-muted-foreground">Tanggal Serah</dt>
                            <dd class="font-medium">
                                {formatTanggal(row.tanggal_serah)}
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
