<script lang="ts">
    import { router } from "@inertiajs/svelte";
    import ChevronLeft from "@lucide/svelte/icons/chevron-left";
    import ChevronRight from "@lucide/svelte/icons/chevron-right";
    import Eye from "@lucide/svelte/icons/eye";
    import FileDown from "@lucide/svelte/icons/file-down";
    import FileText from "@lucide/svelte/icons/file-text";
    import AppHead from "@/components/AppHead.svelte";
    import StatusBastBadge from "@/components/StatusBastBadge.svelte";
    import TipeBastBadge from "@/components/TipeBastBadge.svelte";
    import { Button } from "@/components/ui/button";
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
    import PicBastController from "@/actions/App/Http/Controllers/Pic/PicBastController";
    import PicPortalController from "@/actions/App/Http/Controllers/Pic/PicPortalController";

    type TipeKey = "penyerahan" | "penarikan" | "kehilangan";
    type BastRow = {
        id: number;
        /** Null while a kehilangan letter has no number yet. */
        nomor_bast: string | null;
        tanggal: string | null;
        tipe: TipeKey;
        tipe_label: string;
        status: string;
        status_label: string;
        perangkat_daerah_nama: string;
        /** Signed file: only after Selesai. */
        bisa_unduh_berkas: boolean;
        /** Word letter: only a kehilangan that is not Selesai yet. */
        bisa_unduh_surat: boolean;
    };
    type ValueOption = { value: string; label: string };
    type PdOption = { id: number; nama: string };

    let {
        akun,
        pic,
        mismatch,
        keycloakPd,
        basts,
        filters,
        tipeOptions,
        pdOptions,
    }: {
        akun: {
            name: string;
            jabatan: string;
        };
        pic: {
            jabatan: string | null;
            perangkat_daerah_nama: string | null;
        } | null;
        mismatch: boolean;
        keycloakPd: string | null;
        basts: {
            data: BastRow[];
            total: number;
            current_page: number;
            per_page: number;
        };
        filters: { tipe: string; pd: string };
        tipeOptions: ValueOption[];
        /** Empty unless the PIC has BASTs under more than one perangkat daerah. */
        pdOptions: PdOption[];
    } = $props();

    /* ---------- list: the server filters and pages, the URL holds the state ---------- */
    let tipeFilter = $state(filters.tipe || "all");
    let pdFilter = $state(filters.pd || "all");

    const pageCount = $derived(
        Math.max(1, Math.ceil(basts.total / basts.per_page)),
    );
    const rangeStart = $derived(
        basts.total === 0 ? 0 : (basts.current_page - 1) * basts.per_page + 1,
    );
    const rangeEnd = $derived(
        Math.min(basts.current_page * basts.per_page, basts.total),
    );
    const hasActiveFilters = $derived(
        tipeFilter !== "all" || pdFilter !== "all",
    );
    const emptyText = $derived(
        hasActiveFilters
            ? "Tidak ada BAST yang cocok."
            : "Belum ada BAST. Dokumen BAST atas nama Anda akan tampil di sini.",
    );

    function load(page = 1) {
        const params: Record<string, string | number> = {};

        if (tipeFilter !== "all") params.tipe = tipeFilter;
        if (pdFilter !== "all") params.pd = pdFilter;
        if (page > 1) params.page = page;

        router.get(PicPortalController.index.url(), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ["basts", "filters", "tipeOptions", "pdOptions"],
        });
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

    /* ---------- helpers ---------- */
    // Mobile cards only: a colored left border (and label) per jenis.
    const GARIS: Record<TipeKey, string> = {
        penyerahan: "border-l-emerald-500",
        penarikan: "border-l-blue-500",
        kehilangan: "border-l-orange-500",
    };
    const TEKS: Record<TipeKey, string> = {
        penyerahan: "text-emerald-700 dark:text-emerald-400",
        penarikan: "text-blue-700 dark:text-blue-400",
        kehilangan: "text-orange-700 dark:text-orange-400",
    };

    const dateFormat = new Intl.DateTimeFormat("id-ID", {
        dateStyle: "medium",
    });

    function formatTanggal(iso: string | null): string {
        return iso ? dateFormat.format(new Date(iso)) : "-";
    }
</script>

{#snippet nomorBast(row: BastRow)}
    {#if row.nomor_bast}
        <span class="font-mono text-xs font-semibold break-all">
            {row.nomor_bast}
        </span>
    {:else}
        <span class="text-xs font-semibold text-muted-foreground italic">
            Belum bernomor
        </span>
    {/if}
{/snippet}

{#snippet aksi(row: BastRow, ikon: boolean)}
    {#if row.bisa_unduh_berkas}
        <Button
            variant="outline"
            size={ikon ? "icon" : "sm"}
            href={PicBastController.berkas.url(row.id)}
            target="_blank"
            rel="noopener"
            title="Lihat berkas"
            aria-label="Lihat berkas"
        >
            <Eye />
            {#if !ikon}Lihat{/if}
        </Button>
        <Button
            variant="outline"
            size={ikon ? "icon" : "sm"}
            href={`${PicBastController.berkas.url(row.id)}?unduh=1`}
            title="Unduh berkas"
            aria-label="Unduh berkas"
        >
            <FileDown />
            {#if !ikon}Unduh{/if}
        </Button>
    {/if}
    {#if row.bisa_unduh_surat}
        <Button
            variant="outline"
            size={ikon ? "icon" : "sm"}
            href={PicBastController.surat.url(row.id)}
            title="Unduh Surat"
            aria-label="Unduh Surat"
        >
            <FileDown />
            {#if !ikon}Unduh Surat{/if}
        </Button>
    {/if}
{/snippet}

<AppHead title="Portal PIC" />

<div class="space-y-3">
    <section class="rounded-2xl border bg-card p-4 shadow-xs">
        <p class="text-xs text-muted-foreground">Selamat datang,</p>
        <h1 class="mt-0.5 text-lg leading-snug font-semibold">{akun.name}</h1>
        {#if pic}
            <p class="mt-1 text-xs leading-snug text-muted-foreground">
                {akun.jabatan ?? "PIC"} di {keycloakPd ?? "-"}
            </p>
            <p
                class="mt-3 border-t pt-3 text-sm leading-relaxed text-muted-foreground"
            >
                Anda masuk sebagai PIC perangkat jaringan Kominfo di
                <span class="font-medium text-foreground">
                    {pic.perangkat_daerah_nama ?? "-"}
                </span>.
            </p>
        {:else}
            <p class="mt-1 text-sm leading-snug text-muted-foreground">
                Anda belum terdaftar sebagai PIC di perangkat daerah mana pun.
            </p>
        {/if}
    </section>

    {#if mismatch}
        <section
            class="space-y-1.5 rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm leading-relaxed shadow-xs"
        >
            <p>
                Sepertinya Anda sudah tidak lagi di
                <span class="font-semibold">
                    {pic?.perangkat_daerah_nama ?? "-"}
                </span>, silakan konfirmasi dengan petugas Kominfo untuk
                melakukan perubahan data.
            </p>
        </section>
    {/if}

    <section class="space-y-3">
        <div class="rounded-2xl border bg-card p-4 shadow-xs">
            <div class="flex items-center gap-2">
                <FileText class="size-4 text-muted-foreground" />
                <h2 class="text-sm font-semibold">Daftar BAST</h2>
                <span class="ml-auto text-xs text-muted-foreground">
                    {basts.total} dokumen
                </span>
            </div>

            <div
                class="mt-3 flex flex-col items-stretch gap-2.5 border-t pt-3 sm:flex-row sm:flex-wrap sm:items-center"
            >
                <Select
                    type="single"
                    value={tipeFilter}
                    onValueChange={(v) => {
                        tipeFilter = v;
                        load();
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

                {#if pdOptions.length > 0}
                    <Select
                        type="single"
                        value={pdFilter}
                        onValueChange={(v) => {
                            pdFilter = v;
                            load();
                        }}
                    >
                        <SelectTrigger
                            size="sm"
                            class="w-full text-xs font-semibold data-[size=sm]:h-8 data-[size=sm]:rounded-xl sm:w-64"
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
                {/if}
            </div>
        </div>

        <!-- Desktop table -->
        <div
            class="hidden overflow-hidden rounded-2xl border bg-card shadow-xs md:block"
        >
            <Table class="table-fixed">
                <TableHeader>
                    <TableRow>
                        <!-- <TableHead class="w-[13%] px-3">Jenis</TableHead> -->
                        <TableHead class=" px-3">Nomor</TableHead>
                        <!-- <TableHead class="w-[14%] px-3"></TableHead> -->
                        <TableHead class="w-[22%] px-3">PD/Tanggal</TableHead>
                        <TableHead class="w-[13%] px-3">Jenis/Status</TableHead>
                        <TableHead class="w-[13%] px-3 text-right"></TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {#each basts.data as row (row.id)}
                        <TableRow>
                            <!-- <TableCell class="px-3 whitespace-normal">
                                <TipeBastBadge
                                    tipe={row.tipe}
                                    label={row.tipe_label}
                                />
                            </TableCell> -->
                            <TableCell
                                class="px-3 whitespace-normal [overflow-wrap:anywhere]"
                            >
                                <span
                                    class="text-[10px] flex flex-col items-start gap-1"
                                >
                                    <span
                                        class="text-xs font-semibold {TEKS[
                                            row.tipe
                                        ]}"
                                    >
                                        {row.tipe_label}
                                    </span>
                                    <!-- <TipeBastBadge
                                        tipe={row.tipe}
                                        label={row.tipe_label}
                                    /> -->
                                    {@render nomorBast(row)}
                                </span>
                            </TableCell>
                            <!-- <TableCell class="px-3 text-xs whitespace-normal">
                                {formatTanggal(row.tanggal)}
                            </TableCell> -->
                            <TableCell
                                class="px-3 text-xs whitespace-normal"
                                title={row.perangkat_daerah_nama}
                            >
                                {row.perangkat_daerah_nama}
                                <div class="flex flex-col items-start gap-1">
                                    {formatTanggal(row.tanggal)}
                                </div>
                            </TableCell>
                            <TableCell class="px-3 whitespace-normal">
                                <StatusBastBadge
                                    status={row.status}
                                    label={row.status_label}
                                />
                            </TableCell>
                            <TableCell class="px-3 text-right">
                                <div class="flex justify-end gap-1">
                                    {@render aksi(row, true)}
                                </div>
                            </TableCell>
                        </TableRow>
                    {:else}
                        <TableRow>
                            <TableCell
                                colspan={6}
                                class="py-10 text-center whitespace-normal text-muted-foreground"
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
            {#each basts.data as row (row.id)}
                <div
                    class="rounded-2xl border border-l-4 {GARIS[
                        row.tipe
                    ]} bg-card p-3 shadow-xs"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-semibold {TEKS[row.tipe]}">
                            {row.tipe_label}
                        </span>
                        <StatusBastBadge
                            status={row.status}
                            label={row.status_label}
                        />
                    </div>
                    <p class="mt-2">{@render nomorBast(row)}</p>
                    <p class="text-xs text-muted-foreground">
                        {formatTanggal(row.tanggal)}
                    </p>
                    <p class="mt-2 text-sm leading-snug font-semibold">
                        {row.perangkat_daerah_nama}
                    </p>
                    {#if row.bisa_unduh_berkas || row.bisa_unduh_surat}
                        <div class="mt-3 flex flex-wrap gap-2 border-t pt-3">
                            {@render aksi(row, false)}
                        </div>
                    {/if}
                </div>
            {:else}
                <p
                    class="rounded-2xl border bg-card px-4 py-10 text-center text-sm text-muted-foreground"
                >
                    {emptyText}
                </p>
            {/each}
        </div>

        {#if basts.total > 0}
            <div
                class="flex items-center justify-between gap-3 text-xs text-muted-foreground"
            >
                <span>
                    Menampilkan {rangeStart}–{rangeEnd} dari {basts.total}
                </span>
                {#if pageCount > 1}
                    <nav
                        aria-label="Navigasi halaman"
                        class="flex items-center gap-1"
                    >
                        <Button
                            variant="outline"
                            size="icon"
                            aria-label="Halaman sebelumnya"
                            disabled={basts.current_page <= 1}
                            onclick={() => load(basts.current_page - 1)}
                        >
                            <ChevronLeft />
                        </Button>
                        <span class="px-2 tabular-nums">
                            {basts.current_page} / {pageCount}
                        </span>
                        <Button
                            variant="outline"
                            size="icon"
                            aria-label="Halaman berikutnya"
                            disabled={basts.current_page >= pageCount}
                            onclick={() => load(basts.current_page + 1)}
                        >
                            <ChevronRight />
                        </Button>
                    </nav>
                {/if}
            </div>
        {/if}
    </section>
</div>
