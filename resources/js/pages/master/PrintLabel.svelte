<script module lang="ts">
    import { index } from "@/routes/master/print_label";

    export const layout = {
        breadcrumbs: [
            {
                title: "Cetak Label",
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Form, router } from "@inertiajs/svelte";
    import ArrowDown from "@lucide/svelte/icons/arrow-down";
    import ArrowUp from "@lucide/svelte/icons/arrow-up";
    import Printer from "@lucide/svelte/icons/printer";
    import Search from "@lucide/svelte/icons/search";
    import Settings2 from "@lucide/svelte/icons/settings-2";
    import { untrack } from "svelte";
    import PrintLabelController from "@/actions/App/Http/Controllers/Master/PrintLabelController";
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
    import { bersihkanPola, polaErrors, renderPola } from "@/lib/kodePola";

    type SortKey = "printed_at" | "kode_awal" | "jumlah" | "user";
    type Batch = {
        id: string;
        printed_at: string;
        kode_awal: string;
        kode_akhir: string;
        jumlah: number;
        user_nama: string;
    };
    type FormatInfo = {
        nama: string;
        pola: string;
        nomor_berikutnya: number;
        nomor_terakhir: number | null;
    };

    let {
        batches,
        filters,
        format,
    }: {
        batches: {
            data: Batch[];
            total: number;
            current_page: number;
            per_page: number;
        };
        filters: { q: string; sort: SortKey; dir: "asc" | "desc" };
        format: FormatInfo | null;
    } = $props();

    const DEFAULT_POLA = "{t:405.18}{n:5}{Y}";
    const BULAN = [
        "Jan",
        "Feb",
        "Mar",
        "Apr",
        "Mei",
        "Jun",
        "Jul",
        "Agu",
        "Sep",
        "Okt",
        "Nov",
        "Des",
    ];

    const canPrint = $derived(can("kode.print"));
    const canFormat = $derived(can("kode.manage_format"));

    /* ---------- list: server-side, the URL holds the state ---------- */
    let search = $state(filters.q);
    let sortKey = $state<SortKey>(filters.sort);
    let sortDir = $state<"asc" | "desc">(filters.dir);
    let page = $state(batches.current_page);
    let perPage = $state(batches.per_page);
    let expandedId = $state<string | null>(null);

    function apply() {
        const params: Record<string, string | number> = {};

        if (search.trim() !== "") params.q = search.trim();
        if (sortKey !== "printed_at" || sortDir !== "desc") {
            params.sort = sortKey;
            params.dir = sortDir;
        }
        if (page > 1) params.page = page;
        if (perPage !== 10) params.per_page = perPage;

        router.get(index().url, params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ["batches", "filters", "format"],
        });
    }

    $effect(() => {
        if (page !== batches.current_page || perPage !== batches.per_page) {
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
            ? "Tidak ada riwayat cetak label yang cocok."
            : "Belum ada riwayat cetak label kode aset.",
    );

    /** "2026-11-30 14:05:00" -> date and time labels, without any timezone conversion. */
    function waktu(value: string) {
        const [tanggal, jam = ""] = value.split(" ");
        const [y, m, d] = tanggal.split("-");

        return {
            tanggal: `${Number(d)} ${BULAN[Number(m) - 1] ?? m} ${y}`,
            jam: jam ? `${jam.slice(0, 5)} WIB` : "",
        };
    }

    /* ---------- Cetak Label dialog ---------- */
    let printOpen = $state(false);
    let jumlah = $state<number | null>(10);

    const qty = $derived(
        Math.min(500, Math.max(1, Math.floor(Number(jumlah) || 1))),
    );
    const awalNomor = $derived(format?.nomor_berikutnya ?? 1);
    const previewAwal = $derived(
        format ? renderPola(format.pola, awalNomor) : "",
    );
    const previewAkhir = $derived(
        format ? renderPola(format.pola, awalNomor + qty - 1) : "",
    );

    function openPrint() {
        jumlah = 10;
        printOpen = true;
    }

    /* ---------- Edit Format dialog ---------- */
    let formatOpen = $state(false);
    let formKey = $state(0);
    let polaDraft = $state(DEFAULT_POLA);
    let nomorDraft = $state<number | null>(1);

    const draftErrors = $derived(polaErrors(bersihkanPola(polaDraft)));
    const draftContoh = $derived(
        draftErrors.length === 0
            ? renderPola(
                  bersihkanPola(polaDraft),
                  Math.max(1, Math.floor(Number(nomorDraft) || 1)),
              )
            : "",
    );

    function openFormat() {
        polaDraft = format?.pola ?? DEFAULT_POLA;
        nomorDraft = format?.nomor_berikutnya ?? 1;
        formKey += 1;
        formatOpen = true;
    }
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

{#snippet jumlahBadge(value: number)}
    <span
        class="inline-flex items-center rounded-full border border-primary/30 bg-primary/10 px-2 py-0.5 font-mono text-xs font-semibold text-primary"
    >
        {value} Label
    </span>
{/snippet}

{#snippet kodeRange(row: Batch)}
    <span class="font-mono font-semibold">{row.kode_awal}</span>
    {#if row.kode_awal !== row.kode_akhir}
        <span class="mx-1 text-muted-foreground">s/d</span>
        <span class="font-mono font-semibold">{row.kode_akhir}</span>
    {/if}
{/snippet}

<AppHead title="Cetak Label" />

<div class="flex flex-1 flex-col gap-4 p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">
                Kode Aset &amp; Cetak Label
            </h1>
            <p class="text-sm text-muted-foreground">
                Riwayat penerbitan nomor seri label aset baru dan pengaturan
                format penomoran.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            {#if canFormat}
                <Button
                    variant="outline"
                    onclick={openFormat}
                    data-test="edit-format-button"
                >
                    <Settings2 />
                    Edit Format
                </Button>
            {/if}
            {#if canPrint}
                <Button
                    onclick={openPrint}
                    disabled={!format}
                    data-test="print-label-button"
                >
                    <Printer />
                    Cetak Label
                </Button>
            {/if}
        </div>
    </div>

    {#if !format}
        <p
            class="rounded-2xl border bg-card p-4 text-sm text-muted-foreground shadow-xs"
        >
            Format kode belum diatur.
            {canFormat
                ? "Klik Edit Format untuk membuatnya."
                : "Hubungi admin untuk mengaturnya."}
        </p>
    {/if}

    <div class="rounded-2xl border bg-card p-3.5 shadow-xs sm:p-4">
        <div class="flex items-center justify-end gap-2.5">
            <div class="relative max-w-full flex-1 sm:w-96 sm:flex-initial">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    type="search"
                    placeholder="Cari kode aset, tanggal (2026-11-30), atau pencetak…"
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
                        {@render sortLabel("Waktu Cetak", "printed_at")}
                    </TableHead>
                    <TableHead>
                        {@render sortLabel("Rentang Kode Aset", "kode_awal")}
                    </TableHead>
                    <TableHead class="text-right">
                        {@render sortLabel("Jumlah Label", "jumlah")}
                    </TableHead>
                    <TableHead>
                        {@render sortLabel("Dicetak Oleh", "user")}
                    </TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {#each batches.data as row (row.id)}
                    {@const w = waktu(row.printed_at)}
                    <TableRow>
                        <TableCell class="whitespace-nowrap">
                            <div class="font-medium">{w.tanggal}</div>
                            <div
                                class="font-mono text-xs text-muted-foreground"
                            >
                                {w.jam}
                            </div>
                        </TableCell>
                        <TableCell class="break-all whitespace-normal">
                            {@render kodeRange(row)}
                        </TableCell>
                        <TableCell class="text-right">
                            {@render jumlahBadge(row.jumlah)}
                        </TableCell>
                        <TableCell>{row.user_nama}</TableCell>
                    </TableRow>
                {:else}
                    <TableRow>
                        <TableCell
                            colspan={4}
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
        {#each batches.data as row (row.id)}
            {@const w = waktu(row.printed_at)}
            <div class="rounded-2xl border bg-card p-3 shadow-xs">
                <button
                    type="button"
                    class="flex w-full items-start gap-3 text-left"
                    aria-expanded={expandedId === row.id}
                    onclick={() =>
                        (expandedId = expandedId === row.id ? null : row.id)}
                >
                    <div class="min-w-0 flex-1">
                        <p class="text-xs leading-snug break-all sm:text-sm">
                            {@render kodeRange(row)}
                        </p>
                        <p class="mt-2 text-xs text-muted-foreground">
                            {w.tanggal}{w.jam ? ` • ${w.jam}` : ""}
                        </p>
                    </div>
                    <div class="shrink-0">
                        {@render jumlahBadge(row.jumlah)}
                    </div>
                </button>
                {#if expandedId === row.id}
                    <dl class="mt-3 grid gap-2.5 border-t pt-3 text-xs">
                        <div class="flex flex-col gap-1">
                            <dt class="text-muted-foreground">Dicetak Oleh</dt>
                            <dd class="font-medium">{row.user_nama}</dd>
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

    <DataPagination total={batches.total} bind:page bind:perPage />
</div>

<!-- Cetak Label dialog -->
<Dialog bind:open={printOpen}>
    <DialogContent class="sm:max-w-md">
        <DialogHeader>
            <DialogTitle>Cetak Label Kode Aset</DialogTitle>
            <DialogDescription>
                Nomor urut otomatis melanjutkan dari nomor terakhir.
            </DialogDescription>
        </DialogHeader>

        {#if format}
            <Form
                {...PrintLabelController.store.form()}
                class="space-y-4"
                onSuccess={() => (printOpen = false)}
            >
                {#snippet children({ errors, processing })}
                    <div class="grid gap-2">
                        <Label for="print-jumlah">
                            Jumlah Label yang Dicetak
                        </Label>
                        <Input
                            id="print-jumlah"
                            name="jumlah"
                            type="number"
                            min={1}
                            max={500}
                            step={1}
                            bind:value={jumlah}
                            required
                            class="font-mono text-base font-bold"
                        />
                        <p class="text-xs text-muted-foreground">
                            Maksimal 500 label dalam satu kali proses cetak
                            (1–500).
                        </p>
                        <InputError message={errors.jumlah} />
                    </div>

                    <div class="space-y-2 rounded-xl border bg-muted/50 p-4">
                        <p
                            class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Pratinjau Rentang Nomor
                        </p>
                        <div
                            class="flex flex-col gap-1.5 font-mono text-xs font-bold sm:flex-row sm:items-center sm:gap-2"
                        >
                            <span
                                class="rounded-lg border bg-card px-2.5 py-1 break-all text-primary"
                            >
                                {previewAwal}
                            </span>
                            {#if qty > 1}
                                <span class="text-muted-foreground">s/d</span>
                                <span
                                    class="rounded-lg border bg-card px-2.5 py-1 break-all text-primary"
                                >
                                    {previewAkhir}
                                </span>
                            {/if}
                        </div>
                    </div>

                    <p
                        class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-800 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-300"
                    >
                        Nomor yang sudah dicetak tidak dapat dicetak ulang untuk
                        mencegah duplikasi stiker fisik aset. Setelah klik Cetak
                        Sekarang, lembar label terbuka; gunakan tombol Cetak di
                        sana.
                    </p>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onclick={() => (printOpen = false)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            disabled={processing}
                            data-test="confirm-print-label-button"
                        >
                            <Printer />
                            Cetak Sekarang
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>

<!-- Edit Format dialog -->
<Dialog bind:open={formatOpen}>
    <DialogContent class="sm:max-w-lg">
        <DialogHeader>
            <DialogTitle>Edit Format Kode Aset</DialogTitle>
            <DialogDescription>
                Atur pola kode dan nomor urut berikutnya. Perubahan hanya
                berlaku untuk kode yang dicetak berikutnya.
            </DialogDescription>
        </DialogHeader>

        {#key formKey}
            <Form
                {...PrintLabelController.updateFormat.form()}
                class="space-y-4"
                options={{ preserveScroll: true }}
                onSuccess={() => (formatOpen = false)}
            >
                {#snippet children({ errors, processing })}
                    <div class="grid gap-2">
                        <Label for="format-pola">Pola Kode</Label>
                        <Input
                            id="format-pola"
                            name="pola"
                            bind:value={polaDraft}
                            maxlength={100}
                            required
                            autocomplete="off"
                            class="font-mono text-xs"
                        />
                        <ul class="space-y-0.5 text-xs text-muted-foreground">
                            <li>
                                <span class="font-mono">{"{t:teks}"}</span>
                                teks tetap (huruf, angka, titik, / - _)
                            </li>
                            <li>
                                <span class="font-mono">{"{n:5}"}</span>
                                nomor urut 5 digit (<span class="font-mono"
                                    >{"{n}"}</span
                                > tanpa nol di depan)
                            </li>
                            <li>
                                <span class="font-mono">{"{Y}"}</span>
                                tahun saat dicetak
                            </li>
                            <li>Titik (.) disisipkan otomatis antar bagian.</li>
                        </ul>
                        {#each draftErrors as pesan (pesan)}
                            <p class="text-sm text-red-600 dark:text-red-500">
                                {pesan}
                            </p>
                        {/each}
                        <InputError message={errors.pola} />
                    </div>

                    <div class="grid gap-2">
                        <Label for="format-nomor">Nomor Urut Berikutnya</Label>
                        <Input
                            id="format-nomor"
                            name="nomor_awal"
                            type="number"
                            min={format?.nomor_berikutnya ?? 1}
                            step={1}
                            bind:value={nomorDraft}
                            required
                            class="font-mono text-xs font-semibold"
                        />
                        <p class="text-xs text-muted-foreground">
                            {#if format?.nomor_terakhir}
                                Nomor terakhir yang terbit: {format.nomor_terakhir}.
                                Nomor tidak bisa lebih kecil dari
                                {format.nomor_berikutnya}.
                            {:else}
                                Nomor urut awal yang dipakai pada pencetakan
                                berikutnya.
                            {/if}
                        </p>
                        <InputError message={errors.nomor_awal} />
                    </div>

                    <div class="rounded-xl border bg-muted/50 p-4">
                        <p
                            class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            Hasil Contoh Kode Aset
                        </p>
                        <p
                            class="mt-1.5 font-mono text-sm font-bold break-all text-primary"
                        >
                            {draftContoh || "-"}
                        </p>
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onclick={() => (formatOpen = false)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            disabled={processing || draftErrors.length > 0}
                            data-test="save-format-button"
                        >
                            Simpan Format
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/key}
    </DialogContent>
</Dialog>
