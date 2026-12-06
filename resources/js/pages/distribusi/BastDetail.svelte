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
    import MapPin from "@lucide/svelte/icons/map-pin";
    import Pencil from "@lucide/svelte/icons/pencil";
    import Trash2 from "@lucide/svelte/icons/trash-2";
    import AppHead from "@/components/AppHead.svelte";
    import BastEditDialog from "@/components/BastEditDialog.svelte";
    import BastHapusDialog from "@/components/BastHapusDialog.svelte";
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

    type Pihak = {
        nama: string;
        nip: string | null;
        jabatan: string | null;
    };
    type Koordinat = { teks: string; url: string };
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
    };
    type BastDetail = {
        id: number;
        nomor_bast: string;
        tanggal: string | null;
        tipe: "penyerahan" | "penarikan";
        tipe_label: string;
        status: "draft" | "terunggah" | "selesai";
        status_label: string;
        bisa_diubah: boolean;
        bisa_dihapus: boolean;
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
        ditutup: { pada: string; oleh: string | null } | null;
        perangkat: Perangkat[];
    };

    let { bast }: { bast: BastDetail } = $props();

    let editOpen = $state(false);
    let hapusOpen = $state(false);

    const tampilEdit = $derived(can("bast.update") && bast.bisa_diubah);
    const tampilHapus = $derived(can("bast.delete_draft") && bast.bisa_dihapus);

    /* ---------- helpers ---------- */
    const dateFormat = new Intl.DateTimeFormat("id-ID", {
        dateStyle: "medium",
    });
    const dateTimeFormat = new Intl.DateTimeFormat("id-ID", {
        dateStyle: "medium",
        timeStyle: "short",
    });

    function formatTanggal(iso: string | null): string {
        return iso ? dateFormat.format(new Date(iso)) : "-";
    }

    function formatUkuran(byte: number | null): string {
        if (byte === null) {
            return "-";
        }

        if (byte < 1024 * 1024) {
            return `${Math.max(1, Math.round(byte / 1024))} KB`;
        }

        return `${(byte / (1024 * 1024)).toFixed(1)} MB`;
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
            {#if tampilEdit || tampilHapus}
                <div class="flex shrink-0 items-center gap-2">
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
            {/if}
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

        <!-- Dokumen -->
        <div class="rounded-2xl border bg-card p-4 shadow-xs">
            <h2
                class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
            >
                Dokumen
            </h2>
            <div class="mt-3 grid gap-3 text-sm">
                {#if bast.file}
                    <div class="flex flex-col gap-0.5">
                        <span class="text-xs text-muted-foreground">
                            Berkas bertanda tangan
                        </span>
                        <span class="font-medium break-all">
                            {bast.file.nama || "-"}
                        </span>
                        <span class="text-xs text-muted-foreground">
                            {formatUkuran(bast.file.ukuran)}
                        </span>
                    </div>
                {:else}
                    <p class="text-muted-foreground">
                        Belum ada dokumen bertanda tangan.
                    </p>
                {/if}

                {#if bast.selesai}
                    <div class="flex flex-col gap-0.5">
                        <span class="text-xs text-muted-foreground">
                            Ditutup
                        </span>
                        <span class="font-medium">
                            {dateTimeFormat.format(new Date(bast.ditutup.pada))}
                        </span>
                        <span class="text-xs text-muted-foreground">
                            oleh {bast.ditutup.oleh ?? "-"}
                        </span>
                    </div>
                {/if}
            </div>
        </div>
    </div>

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
                        </TableRow>
                    {:else}
                        <TableRow>
                            <TableCell
                                colspan={5}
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
            bast={{ id: bast.id, nomor_bast: bast.nomor_bast }}
            dariDetail
        />
    {/if}
</div>
