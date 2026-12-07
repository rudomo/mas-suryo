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
    import { Link } from "@inertiajs/svelte";
    import MapPin from "@lucide/svelte/icons/map-pin";
    import Pencil from "@lucide/svelte/icons/pencil";
    import Trash2 from "@lucide/svelte/icons/trash-2";
    import AppHead from "@/components/AppHead.svelte";
    import BastDokumenCard from "@/components/BastDokumenCard.svelte";
    import BastEditDialog from "@/components/BastEditDialog.svelte";
    import BastHapusDialog from "@/components/BastHapusDialog.svelte";
    import BastItemHapusDialog from "@/components/BastItemHapusDialog.svelte";
    import BastRiwayatFileCard from "@/components/BastRiwayatFileCard.svelte";
    import BastSelesaiTombol from "@/components/BastSelesaiTombol.svelte";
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
    type Perangkat = {
        id: number;
        barang_id: number;
        nama: string;
        kategori_nama: string | null;
        kategori_icon: string | null;
        serial: string | null;
        kode: string | null;
        kondisi_serah: string | null;
        kondisi_kembali: string | null;
        tanggal_serah: string | null;
        tanggal_kembali: string | null;
        lokasi_penempatan: string;
        koordinat: Koordinat | null;
        catatan: string | null;
        /** On a penyerahan BAST: the penarikan BAST that pulled this device back. */
        ditarik: Ditarik | null;
        /** On a penarikan BAST: the penyerahan BAST this device came from. */
        bast_serah: { bast_id: number; nomor_bast: string } | null;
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
        nomor_bast: string;
        tanggal: string | null;
        tipe: "penyerahan" | "penarikan";
        tipe_label: string;
        status: StatusKey;
        status_label: string;
        bisa_diubah: boolean;
        bisa_dihapus: boolean;
        bisa_hapus_item: boolean;
        bisa_unggah_file: boolean;
        bisa_hapus_file: boolean;
        bisa_ganti_file_selesai: boolean;
        bisa_diselesaikan: boolean;
        bukan_baik: BukanBaik[];
        tempat: string | null;
        catatan: string | null;
        perangkat_daerah_nama: string;
        pihak_satu: Pihak;
        pihak_dua: Pihak;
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

    let editOpen = $state(false);
    let hapusOpen = $state(false);
    let hapusItemOpen = $state(false);
    let hapusItemTarget = $state<Perangkat | null>(null);

    const tampilEdit = $derived(can("bast.update") && bast.bisa_diubah);
    const tampilHapus = $derived(can("bast.delete_draft") && bast.bisa_dihapus);
    // Removing one device is only for a draft or terunggah penarikan.
    const tampilHapusItem = $derived(
        can("distribusi.delete") && bast.bisa_hapus_item,
    );

    /* ---------- helpers ---------- */
    const dateFormat = new Intl.DateTimeFormat("id-ID", {
        dateStyle: "medium",
    });

    function formatTanggal(iso: string | null): string {
        return iso ? dateFormat.format(new Date(iso)) : "-";
    }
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

<!-- On a penarikan BAST: the penyerahan BAST this device came from. -->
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

<AppHead title="BAST {bast.nomor_bast}" />

<div class="flex flex-1 flex-col gap-4 p-4">
    <!-- Header -->
    <div class="rounded-2xl border bg-card p-4 shadow-xs">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs text-muted-foreground">Nomor BAST</p>
                <h1
                    class="font-mono text-lg font-semibold tracking-tight break-all"
                >
                    {bast.nomor_bast}
                </h1>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <BastSelesaiTombol {bast} />
                {#if tampilEdit}
                    <Button
                        type="button"
                        variant="outline"
                        onclick={() => (editOpen = true)}
                    >
                        <Pencil />
                        Edit
                    </Button>
                {/if}
                {#if tampilHapus}
                    <Button
                        type="button"
                        variant="outline"
                        class="text-destructive hover:text-destructive"
                        onclick={() => (hapusOpen = true)}
                    >
                        <Trash2 />
                        Hapus
                    </Button>
                {/if}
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
                Informasi BAST
            </h2>
            <dl class="mt-3 grid gap-3 text-sm">
                <div class="flex flex-col gap-0.5">
                    <dt class="text-xs text-muted-foreground">Tanggal</dt>
                    <dd class="font-medium">{formatTanggal(bast.tanggal)}</dd>
                </div>
                <div class="flex flex-col gap-0.5">
                    <dt class="text-xs text-muted-foreground">
                        Tempat ttd BAST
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
        {@render pihakCard("Pihak Kesatu", bast.pihak_satu, null)}
        {@render pihakCard(
            "Pihak Kedua",
            bast.pihak_dua,
            bast.perangkat_daerah_nama,
        )}
    </div>

    <!-- Daftar perangkat -->
    <div class="rounded-2xl border bg-card shadow-xs">
        <div class="border-b p-4">
            <h2
                class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
            >
                Daftar Perangkat
            </h2>
            <p class="text-sm font-medium">{bast.perangkat.length} unit</p>
        </div>

        <!-- Desktop table -->
        <div class="hidden md:block">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Perangkat</TableHead>
                        <TableHead>Serial / Kode</TableHead>
                        <TableHead>Kondisi</TableHead>
                        <TableHead>Lokasi Instalasi</TableHead>
                        <TableHead>Catatan</TableHead>
                        {#if tampilHapusItem}
                            <TableHead class="w-16 text-right">
                                <span class="sr-only">Aksi</span>
                            </TableHead>
                        {/if}
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {#each bast.perangkat as row (row.id)}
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
                                        <div
                                            class="text-xs text-muted-foreground"
                                        >
                                            {row.kategori_nama ?? "-"}
                                        </div>
                                        {@render asalInfo(row.bast_serah)}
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
                                    Kode: {row.kode ?? "-"}
                                </div>
                            </TableCell>
                            <TableCell>
                                <div class="flex flex-col items-start gap-1">
                                    {#if row.kondisi_serah}
                                        <KondisiBadge
                                            nama={row.kondisi_serah}
                                        />
                                    {/if}
                                    {#if row.kondisi_kembali}
                                        <div class="flex items-center gap-1.5">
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
                                            {@render ditarikInfo(row.ditarik)}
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
                            {#if tampilHapusItem}
                                <TableCell class="text-right">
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
                                </TableCell>
                            {/if}
                        </TableRow>
                    {:else}
                        <TableRow>
                            <TableCell
                                colspan={tampilHapusItem ? 6 : 5}
                                class="py-10 text-center text-muted-foreground"
                            >
                                Tidak ada perangkat pada BAST ini.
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
                        <div class="flex flex-col gap-0.5">
                            <dt class="text-muted-foreground">
                                Lokasi Instalasi
                            </dt>
                            <dd class="font-medium">{row.lokasi_penempatan}</dd>
                            <dd>{@render koordinatLink(row.koordinat)}</dd>
                        </div>
                        {#if row.catatan}
                            <div class="flex flex-col gap-0.5">
                                <dt class="text-muted-foreground">Catatan</dt>
                                <dd class="font-medium whitespace-pre-line">
                                    {row.catatan}
                                </dd>
                            </div>
                        {/if}
                    </dl>
                    {#if tampilHapusItem}
                        <Button
                            type="button"
                            variant="outline"
                            class="mt-3 text-destructive hover:text-destructive"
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
            {:else}
                <p class="py-6 text-center text-sm text-muted-foreground">
                    Tidak ada perangkat pada BAST ini.
                </p>
            {/each}
        </div>
    </div>
    {#if tampilEdit}
        <BastEditDialog bind:open={editOpen} bastId={bast.id} />
    {/if}
    {#if tampilHapus}
        <BastHapusDialog
            bind:open={hapusOpen}
            bast={{
                id: bast.id,
                nomor_bast: bast.nomor_bast,
                ada_berkas: bast.file !== null,
                tipe: bast.tipe,
            }}
            dariDetail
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
                nomor_bast: bast.nomor_bast,
                jumlah: bast.perangkat.length,
                ada_berkas: bast.file !== null,
            }}
        />
    {/if}
</div>
