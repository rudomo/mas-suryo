<script module lang="ts">
    import { index } from "@/routes/distribusi/bast";

    export const layout = {
        breadcrumbs: [
            {
                title: "BAST",
                href: index(),
            },
            {
                title: "Detail BAST",
                href: "#",
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from "@inertiajs/svelte";
    import MapPin from "@lucide/svelte/icons/map-pin";
    import Package from "@lucide/svelte/icons/package";
    import Plus from "@lucide/svelte/icons/plus";
    import Trash2 from "@lucide/svelte/icons/trash-2";
    import AppHead from "@/components/AppHead.svelte";
    import BastAksiMenu from "@/components/BastAksiMenu.svelte";
    import BastDokumenCard from "@/components/BastDokumenCard.svelte";
    import BastItemHapusDialog from "@/components/BastItemHapusDialog.svelte";
    import BastPerangkatTambahDialog from "@/components/BastPerangkatTambahDialog.svelte";
    import BastRiwayatFileCard from "@/components/BastRiwayatFileCard.svelte";
    import CategoryIcon from "@/components/CategoryIcon.svelte";
    import KondisiBadge from "@/components/KondisiBadge.svelte";
    import StatusBastBadge from "@/components/StatusBastBadge.svelte";
    import TipeBastBadge from "@/components/TipeBastBadge.svelte";
    import { Button } from "@/components/ui/button";
    import {
        Table,
        TableBody,
        TableCell,
        TableHead,
        TableHeader,
        TableRow,
    } from "@/components/ui/table";
    import { can } from "@/lib/can";
    import { show } from "@/routes/distribusi/bast";
    import { index as terpasangIndex } from "@/routes/distribusi/terpasang";

    type Pihak = {
        nama: string;
        nip: string | null;
        jabatan: string | null;
    };
    type Koordinat = { teks: string; url: string };
    type StatusKey = "draft" | "terunggah" | "selesai" | "kadaluarsa";
    type Ditarik = {
        bast_id: number;
        nomor_bast: string;
        tanggal: string | null;
        status: StatusKey;
        status_label: string;
        kondisi_kembali: string | null;
    };
    /** On a penyerahan BAST: the Selesai kehilangan letter that closed this device. */
    type HilangInfo = {
        bast_id: number;
        nomor_bast: string | null;
        tanggal: string | null;
        status: StatusKey;
        status_label: string;
        ditemukan: boolean;
        ditemukan_at: string | null;
        kondisi_ditemukan: string | null;
    };
    /** On a kehilangan letter: still missing, or found again. */
    type Kejadian = {
        ditemukan: boolean;
        ditemukan_at: string | null;
        kondisi_ditemukan: string | null;
    };
    type Perangkat = {
        id: number;
        barang_id: number;
        /** Penyerahan/penarikan rows: the device is still installed (stay is open). */
        bisa_lihat_terpasang?: boolean;
        nama: string;
        kategori_nama: string | null;
        kategori_icon: string | null;
        serial: string | null;
        kode: string | null;
        kondisi_serah: string | null;
        kondisi_kembali: string | null;
        tanggal_serah: string | null;
        tanggal_kembali: string | null;
        lokasi_penempatan: string | null;
        koordinat: Koordinat | null;
        catatan: string | null;
        /** On a penyerahan BAST: the penarikan BAST that pulled this device back. */
        ditarik: Ditarik | null;
        /** On a penyerahan BAST: the kehilangan letter that closed this device. */
        hilang: HilangInfo | null;
        /** On a penarikan or kehilangan BAST: the penyerahan BAST this device came from. */
        bast_serah: { bast_id: number; nomor_bast: string } | null;
        /* Kehilangan letter rows only. */
        lokasi?: string | null;
        kronologi?: string | null;
        tanggal_hilang?: string | null;
        kejadian?: Kejadian | null;
    };
    type BukanBaik = {
        barang_id: number;
        nama: string;
        serial: string | null;
        kode: string | null;
        kondisi: string | null;
    };
    type FileLog = {
        id: number;
        file_nama: string | null;
        file_mime: string | null;
        file_ukuran: number | null;
        alasan: string;
        oleh: string | null;
        pada: string;
    };
    type BastDetail = {
        id: number;
        /** Null while a kehilangan letter has no number yet. */
        nomor_bast: string | null;
        tanggal: string | null;
        tipe: "penyerahan" | "penarikan" | "kehilangan";
        tipe_label: string;
        status: StatusKey;
        status_label: string;
        bisa_diubah: boolean;
        bisa_dihapus: boolean;
        bisa_hapus_item: boolean;
        bisa_tambah_perangkat: boolean;
        bisa_unggah_file: boolean;
        bisa_hapus_file: boolean;
        bisa_ganti_file_selesai: boolean;
        bisa_diselesaikan: boolean;
        bukan_baik: BukanBaik[];
        tempat: string | null;
        catatan: string | null;
        perangkat_daerah_nama: string;
        /** Null for a kehilangan letter. */
        pihak_satu: Pihak | null;
        pihak_dua: Pihak;
        /* Kehilangan letter only (null for the other types). */
        tanggal_hilang: string | null;
        nomor_belum_diisi: boolean;
        nomor_awalan: string | null;
        nomor_akhiran: string | null;
        tahun_surat: number | null;
        file: {
            nama: string | null;
            mime: string | null;
            ukuran: number | null;
        } | null;
        file_logs: FileLog[] | null;
        ditutup: { pada: string; oleh: string | null } | null;
        perangkat: Perangkat[];
    };

    let { bast }: { bast: BastDetail } = $props();

    let tambahOpen = $state(false);
    let hapusItemOpen = $state(false);
    let hapusItemTarget = $state<Perangkat | null>(null);

    const kehilangan = $derived(bast.tipe === "kehilangan");
    const judulHalaman = $derived(
        kehilangan
            ? `Surat Kehilangan ${bast.nomor_bast ?? "(belum bernomor)"}`
            : `BAST ${bast.nomor_bast}`,
    );
    // Plain name for dialogs while a kehilangan letter has no number.
    const sebutan = $derived(
        bast.nomor_bast ?? "Surat kehilangan (belum bernomor)",
    );

    // Adding and removing devices: draft or terunggah penyerahan and penarikan (never a kehilangan letter).
    const tampilTambah = $derived(
        can("distribusi.create") && bast.bisa_tambah_perangkat,
    );
    const tampilHapusItem = $derived(
        can("bast.delete_draft") && bast.bisa_hapus_item,
    );
    // Shortcut to the device in Perangkat Terpasang (where it can be reported missing).
    const tampilLihatTerpasang = $derived(
        !kehilangan &&
            can("distribusi.view") &&
            bast.perangkat.some((p) => p.bisa_lihat_terpasang),
    );
    const tampilAksi = $derived(tampilHapusItem || tampilLihatTerpasang);

    function lihatDiTerpasang(row: Perangkat) {
        router.visit(terpasangIndex({ query: { stay: row.id } }).url);
    }
    /* ---------- helpers ---------- */
    const dateFormat = new Intl.DateTimeFormat("id-ID", {
        dateStyle: "medium",
    });

    function formatTanggal(iso: string | null | undefined): string {
        return iso ? dateFormat.format(new Date(iso)) : "-";
    }

    const BADGE =
        "inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap";
    const BADGE_HILANG =
        "border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800/70 dark:bg-rose-950/60 dark:text-rose-300";
    const BADGE_DITEMUKAN =
        "border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800/70 dark:bg-emerald-950/60 dark:text-emerald-300";
</script>

{#snippet koordinatLink(k: Koordinat | null)}
    {#if k}
        <a
            href={k.url}
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1 font-mono text-xs text-primary hover:underline"
            aria-label="Buka {k.teks} di Google Maps"
        >
            <MapPin class="size-3.5 shrink-0" />
            {k.teks}
        </a>
    {/if}
{/snippet}

<!-- A device pulled back by a penarikan BAST: badge, link to that BAST and its status. -->
{#snippet ditarikInfo(d: Ditarik)}
    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
        <span
            class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap text-amber-700 dark:border-amber-800/70 dark:bg-amber-950/60 dark:text-amber-300"
        >
            Ditarik
        </span>
        <StatusBastBadge status={d.status} label={d.status_label} />
    </div>
    <Link
        href={show(d.bast_id).url}
        class="font-mono text-xs text-primary hover:underline [overflow-wrap:anywhere]"
    >
        {d.nomor_bast}
    </Link>
    <span class="text-[11px] text-muted-foreground">
        {formatTanggal(d.tanggal)}
    </span>
{/snippet}

<!-- A device closed by a kehilangan letter: badge, link to that letter, loss date, and found state. -->
{#snippet hilangInfo(h: HilangInfo)}
    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
        <span class="{BADGE} {BADGE_HILANG}">Hilang</span>
        {#if h.ditemukan}
            <span class="{BADGE} {BADGE_DITEMUKAN}">Ditemukan</span>
        {/if}
        <StatusBastBadge status={h.status} label={h.status_label} />
    </div>
    <Link
        href={show(h.bast_id).url}
        class="font-mono text-xs text-primary hover:underline [overflow-wrap:anywhere]"
    >
        {h.nomor_bast ?? "Surat kehilangan"}
    </Link>
    <span class="text-[11px] text-muted-foreground">
        Hilang {formatTanggal(h.tanggal)}
    </span>
    {#if h.ditemukan}
        <span class="text-[11px] text-muted-foreground">
            Ditemukan {formatTanggal(h.ditemukan_at)}
            {#if h.kondisi_ditemukan}
                · kondisi {h.kondisi_ditemukan}
            {/if}
        </span>
    {/if}
{/snippet}

<!-- On a kehilangan letter: the device is still missing, or was found again. -->
{#snippet kejadianInfo(k: Kejadian | null | undefined)}
    {#if k?.ditemukan}
        <div class="flex flex-col items-start gap-1">
            <span class="{BADGE} {BADGE_DITEMUKAN}">Ditemukan</span>
            <span class="text-[11px] text-muted-foreground">
                {formatTanggal(k.ditemukan_at)}
            </span>
            {#if k.kondisi_ditemukan}
                <div class="flex items-center gap-1.5">
                    <span class="text-[11px] text-muted-foreground">
                        Kondisi:
                    </span>
                    <KondisiBadge nama={k.kondisi_ditemukan} />
                </div>
            {/if}
        </div>
    {:else}
        <span class="{BADGE} {BADGE_HILANG}">Hilang</span>
    {/if}
{/snippet}

<!-- On a penarikan or kehilangan BAST: the penyerahan BAST this device came from. -->
{#snippet asalInfo(a: { bast_id: number; nomor_bast: string } | null)}
    {#if a}
        <span class="text-[11px] text-muted-foreground">
            Dari BAST
            <Link
                href={show(a.bast_id).url}
                class="font-mono text-primary hover:underline [overflow-wrap:anywhere]"
            >
                {a.nomor_bast}
            </Link>
        </span>
    {/if}
{/snippet}

{#snippet pihakCard(judul: string, pihak: Pihak, instansi: string | null)}
    <div class="rounded-2xl border bg-card p-4 shadow-xs">
        <h2
            class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
        >
            {judul}
        </h2>
        <p class="mt-2 text-base leading-snug font-semibold">{pihak.nama}</p>
        {#if instansi}
            <p class="text-sm text-muted-foreground">{instansi}</p>
        {/if}
        <dl class="mt-3 grid gap-2 text-sm">
            <div class="flex flex-col gap-0.5">
                <dt class="text-xs text-muted-foreground">NIP</dt>
                <dd class="font-mono font-medium">{pihak.nip || "-"}</dd>
            </div>
            <div class="flex flex-col gap-0.5">
                <dt class="text-xs text-muted-foreground">Jabatan</dt>
                <dd class="font-medium">{pihak.jabatan || "-"}</dd>
            </div>
        </dl>
    </div>
{/snippet}

{#snippet cellPerangkat(row: Perangkat)}
    <div class="flex items-center gap-3">
        <CategoryIcon icon={row.kategori_icon} tipe="non_consumable" />
        <div class="min-w-0">
            <div class="leading-snug font-semibold">
                {row.nama}
            </div>
            <div class="text-xs text-muted-foreground">
                {row.kategori_nama ?? "-"}
            </div>
            {@render asalInfo(row.bast_serah)}
        </div>
    </div>
{/snippet}

{#snippet cellSerial(row: Perangkat)}
    <div class="font-mono text-xs font-semibold">
        SN: {row.serial ?? "-"}
    </div>
    <div class="font-mono text-[11px] text-muted-foreground">
        Kode: {row.kode ?? "-"}
    </div>
{/snippet}

<AppHead title={judulHalaman} />

<div class="flex flex-1 flex-col gap-4 p-4">
    <!-- Header -->
    <div class="rounded-2xl border bg-card p-4 shadow-xs">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
                <p class="text-xs text-muted-foreground">
                    {kehilangan ? "Nomor Surat" : "Nomor BAST"}
                </p>
                <h1
                    class="font-mono text-lg font-semibold tracking-tight break-all"
                >
                    {#if bast.nomor_bast}
                        {bast.nomor_bast}
                    {:else}
                        <span
                            class="font-sans font-semibold text-muted-foreground italic"
                        >
                            Belum bernomor
                        </span>
                    {/if}
                </h1>
            </div>
            <div class="shrink-0">
                <BastAksiMenu {bast} />
            </div>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <TipeBastBadge tipe={bast.tipe} label={bast.tipe_label} />
            <StatusBastBadge status={bast.status} label={bast.status_label} />
            <span class="text-sm text-muted-foreground">
                {formatTanggal(bast.tanggal)}
            </span>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <!-- Dokumen -->
        <BastDokumenCard {bast} />
        <!-- Informasi -->
        <div class="rounded-2xl border bg-card p-4 shadow-xs">
            <h2
                class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
            >
                {kehilangan ? "Informasi Surat" : "Informasi BAST"}
            </h2>
            <dl class="mt-3 grid gap-3 text-sm">
                <div class="flex flex-col gap-0.5">
                    <dt class="text-xs text-muted-foreground">
                        {kehilangan ? "Tanggal Surat" : "Tanggal"}
                    </dt>
                    <dd class="font-medium">{formatTanggal(bast.tanggal)}</dd>
                </div>
                {#if kehilangan}
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-xs text-muted-foreground">
                            Tanggal Kehilangan
                        </dt>
                        <dd class="font-medium">
                            {formatTanggal(bast.tanggal_hilang)}
                        </dd>
                    </div>
                {/if}
                <div class="flex flex-col gap-0.5">
                    <dt class="text-xs text-muted-foreground">
                        {kehilangan ? "Tempat ttd Surat" : "Tempat ttd BAST"}
                    </dt>
                    <dd class="font-medium">{bast.tempat || "-"}</dd>
                </div>
                <div class="flex flex-col gap-0.5">
                    <dt class="text-xs text-muted-foreground">Catatan</dt>
                    <dd class="font-medium whitespace-pre-line">
                        {bast.catatan || "-"}
                    </dd>
                </div>
            </dl>
        </div>
    </div>

    <!-- Riwayat file (admin) -->
    {#if bast.file_logs && bast.file_logs.length > 0}
        <BastRiwayatFileCard bastId={bast.id} logs={bast.file_logs} />
    {/if}

    <!-- Pihak -->
    <div class="grid gap-4 md:grid-cols-2">
        {#if kehilangan}
            {@render pihakCard(
                "PIC Perangkat Daerah",
                bast.pihak_dua,
                bast.perangkat_daerah_nama,
            )}
        {:else}
            {#if bast.pihak_satu}
                {@render pihakCard("Pihak Kesatu", bast.pihak_satu, null)}
            {/if}
            {@render pihakCard(
                "Pihak Kedua",
                bast.pihak_dua,
                bast.perangkat_daerah_nama,
            )}
        {/if}
    </div>

    <!-- Daftar perangkat -->
    <div class="rounded-2xl border bg-card shadow-xs">
        <div
            class="flex flex-wrap items-center justify-between gap-3 border-b p-4"
        >
            <div>
                <h2
                    class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                >
                    Daftar Perangkat
                </h2>
                <p class="text-sm font-medium">{bast.perangkat.length} unit</p>
            </div>
            {#if tampilTambah}
                <Button
                    type="button"
                    variant="outline"
                    onclick={() => (tambahOpen = true)}
                >
                    <Plus />
                    Tambah Perangkat
                </Button>
            {/if}
        </div>

        <!-- Desktop table -->
        <div class="hidden md:block">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Perangkat</TableHead>
                        <TableHead>Serial / Kode</TableHead>
                        {#if kehilangan}
                            <TableHead>Status</TableHead>
                            <TableHead>Lokasi</TableHead>
                            <TableHead>Kronologi</TableHead>
                        {:else}
                            <TableHead>Kondisi</TableHead>
                            <TableHead>Lokasi Instalasi</TableHead>
                            <TableHead>Catatan</TableHead>
                        {/if}
                        {#if tampilAksi}
                            <TableHead class="w-24 text-right">
                                <span class="sr-only">Aksi</span>
                            </TableHead>
                        {/if}
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {#each bast.perangkat as row (row.id)}
                        <TableRow>
                            <TableCell>
                                {@render cellPerangkat(row)}
                            </TableCell>
                            <TableCell>
                                {@render cellSerial(row)}
                            </TableCell>
                            {#if kehilangan}
                                <TableCell>
                                    {@render kejadianInfo(row.kejadian)}
                                </TableCell>
                                <TableCell>
                                    <div class="leading-snug font-medium">
                                        {row.lokasi || "-"}
                                    </div>
                                    <div class="mt-0.5">
                                        {@render koordinatLink(row.koordinat)}
                                    </div>
                                </TableCell>
                                <TableCell class="text-sm whitespace-pre-line">
                                    {row.kronologi || "-"}
                                </TableCell>
                            {:else}
                                <TableCell>
                                    <div
                                        class="flex flex-col items-start gap-1"
                                    >
                                        {#if row.kondisi_serah}
                                            <KondisiBadge
                                                nama={row.kondisi_serah}
                                            />
                                        {/if}
                                        {#if row.kondisi_kembali}
                                            <div
                                                class="flex items-center gap-1.5"
                                            >
                                                <span
                                                    class="text-[11px] text-muted-foreground"
                                                >
                                                    Kembali:
                                                </span>
                                                <KondisiBadge
                                                    nama={row.kondisi_kembali}
                                                />
                                            </div>
                                        {/if}
                                        {#if row.ditarik}
                                            <div
                                                class="mt-1 flex flex-col items-start gap-1"
                                            >
                                                {@render ditarikInfo(
                                                    row.ditarik,
                                                )}
                                            </div>
                                        {/if}
                                        {#if row.hilang}
                                            <div
                                                class="mt-1 flex flex-col items-start gap-1"
                                            >
                                                {@render hilangInfo(row.hilang)}
                                            </div>
                                        {/if}
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <div class="leading-snug font-medium">
                                        {row.lokasi_penempatan}
                                    </div>
                                    <div class="mt-0.5">
                                        {@render koordinatLink(row.koordinat)}
                                    </div>
                                </TableCell>
                                <TableCell class="text-sm whitespace-pre-line">
                                    {row.catatan || "-"}
                                </TableCell>
                            {/if}
                            {#if tampilAksi}
                                <TableCell class="text-right">
                                    <div class="flex justify-end gap-1">
                                        {#if tampilLihatTerpasang && row.bisa_lihat_terpasang}
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label="Lihat {row.nama} di Perangkat Terpasang"
                                                title="Lihat di Perangkat Terpasang"
                                                onclick={() =>
                                                    lihatDiTerpasang(row)}
                                            >
                                                <Package />
                                            </Button>
                                        {/if}
                                        {#if tampilHapusItem}
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                class="text-destructive hover:text-destructive"
                                                aria-label="Hapus {row.nama} dari BAST"
                                                title="Hapus dari BAST"
                                                onclick={() => {
                                                    hapusItemTarget = row;
                                                    hapusItemOpen = true;
                                                }}
                                            >
                                                <Trash2 />
                                            </Button>
                                        {/if}
                                    </div>
                                </TableCell>
                            {/if}
                        </TableRow>
                    {:else}
                        <TableRow>
                            <TableCell
                                colspan={tampilAksi ? 6 : 5}
                                class="py-10 text-center text-muted-foreground"
                            >
                                {kehilangan
                                    ? "Tidak ada perangkat pada surat ini."
                                    : "Tidak ada perangkat pada BAST ini."}
                            </TableCell>
                        </TableRow>
                    {/each}
                </TableBody>
            </Table>
        </div>

        <!-- Mobile cards -->
        <div class="space-y-3 p-3 md:hidden">
            {#each bast.perangkat as row (row.id)}
                <div class="rounded-xl border p-3">
                    <p class="text-sm leading-snug font-semibold">{row.nama}</p>
                    <p class="text-xs text-muted-foreground">
                        {row.kategori_nama ?? "-"}
                    </p>
                    {@render asalInfo(row.bast_serah)}
                    {#if kehilangan}
                        <div class="mt-2">
                            {@render kejadianInfo(row.kejadian)}
                        </div>
                    {:else}
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            {#if row.kondisi_serah}
                                <KondisiBadge nama={row.kondisi_serah} />
                            {/if}
                            {#if row.kondisi_kembali}
                                <span class="text-[11px] text-muted-foreground">
                                    Kembali:
                                </span>
                                <KondisiBadge nama={row.kondisi_kembali} />
                            {/if}
                        </div>
                        {#if row.ditarik}
                            <div class="mt-2 flex flex-col items-start gap-1">
                                {@render ditarikInfo(row.ditarik)}
                            </div>
                        {/if}
                        {#if row.hilang}
                            <div class="mt-2 flex flex-col items-start gap-1">
                                {@render hilangInfo(row.hilang)}
                            </div>
                        {/if}
                    {/if}
                    <dl class="mt-3 grid gap-2 text-xs">
                        <div class="flex flex-col gap-0.5">
                            <dt class="text-muted-foreground">Serial Number</dt>
                            <dd class="font-mono font-medium break-all">
                                {row.serial ?? "-"}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <dt class="text-muted-foreground">Kode Barang</dt>
                            <dd class="font-mono font-medium break-all">
                                {row.kode ?? "-"}
                            </dd>
                        </div>
                        {#if kehilangan}
                            <div class="flex flex-col gap-0.5">
                                <dt class="text-muted-foreground">Lokasi</dt>
                                <dd class="font-medium">{row.lokasi || "-"}</dd>
                                <dd>{@render koordinatLink(row.koordinat)}</dd>
                            </div>
                            {#if row.kronologi}
                                <div class="flex flex-col gap-0.5">
                                    <dt class="text-muted-foreground">
                                        Kronologi
                                    </dt>
                                    <dd class="font-medium whitespace-pre-line">
                                        {row.kronologi}
                                    </dd>
                                </div>
                            {/if}
                        {:else}
                            <div class="flex flex-col gap-0.5">
                                <dt class="text-muted-foreground">
                                    Lokasi Instalasi
                                </dt>
                                <dd class="font-medium">
                                    {row.lokasi_penempatan}
                                </dd>
                                <dd>{@render koordinatLink(row.koordinat)}</dd>
                            </div>
                            {#if row.catatan}
                                <div class="flex flex-col gap-0.5">
                                    <dt class="text-muted-foreground">
                                        Catatan
                                    </dt>
                                    <dd class="font-medium whitespace-pre-line">
                                        {row.catatan}
                                    </dd>
                                </div>
                            {/if}
                        {/if}
                    </dl>
                    {#if tampilAksi}
                        <div class="mt-3 flex flex-wrap gap-2">
                            {#if tampilLihatTerpasang && row.bisa_lihat_terpasang}
                                <Button
                                    type="button"
                                    variant="outline"
                                    onclick={() => lihatDiTerpasang(row)}
                                >
                                    <Package />
                                    Lihat Perangkat
                                </Button>
                            {/if}
                            {#if tampilHapusItem}
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="text-destructive hover:text-destructive"
                                    onclick={() => {
                                        hapusItemTarget = row;
                                        hapusItemOpen = true;
                                    }}
                                >
                                    <Trash2 />
                                    Hapus dari BAST
                                </Button>
                            {/if}
                        </div>
                    {/if}
                </div>
            {:else}
                <p class="py-6 text-center text-sm text-muted-foreground">
                    {kehilangan
                        ? "Tidak ada perangkat pada surat ini."
                        : "Tidak ada perangkat pada BAST ini."}
                </p>
            {/each}
        </div>
    </div>
    {#if tampilTambah}
        <BastPerangkatTambahDialog
            bind:open={tambahOpen}
            bast={{ id: bast.id, tipe: bast.tipe, nomor_bast: bast.nomor_bast }}
        />
    {/if}
    {#if tampilHapusItem}
        <BastItemHapusDialog
            bind:open={hapusItemOpen}
            item={hapusItemTarget
                ? {
                      id: hapusItemTarget.id,
                      nama: hapusItemTarget.nama,
                      kode: hapusItemTarget.kode,
                  }
                : null}
            bast={{
                id: bast.id,
                tipe: bast.tipe,
                nomor_bast: sebutan,
                jumlah: bast.perangkat.length,
                ada_berkas: bast.file !== null,
            }}
        />
    {/if}
</div>
