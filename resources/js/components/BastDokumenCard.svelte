<script lang="ts">
    import Eye from "@lucide/svelte/icons/eye";
    import FileText from "@lucide/svelte/icons/file-down";
    import Upload from "@lucide/svelte/icons/upload";
    import RefreshCw from "@lucide/svelte/icons/refresh-cw";
    import Trash2 from "@lucide/svelte/icons/trash-2";
    import BastPdfController from "@/actions/App/Http/Controllers/Distribusi/BastPdfController";
    import BastSuratController from "@/actions/App/Http/Controllers/Distribusi/BastSuratController";
    import BastBerkasHapusDialog from "@/components/BastBerkasHapusDialog.svelte";
    import BastBerkasPreviewDialog from "@/components/BastBerkasPreviewDialog.svelte";
    import BastBerkasUploadDialog from "@/components/BastBerkasUploadDialog.svelte";
    import { Button } from "@/components/ui/button";
    import { can } from "@/lib/can";
    import { formatUkuran } from "@/lib/ukuran";

    type BukanBaik = {
        barang_id: number;
        nama: string;
        serial: string | null;
        kode: string | null;
        kondisi: string | null;
    };

    let {
        bast,
    }: {
        bast: {
            id: number;
            /** Null while a kehilangan letter has no number yet. */
            nomor_bast: string | null;
            tipe: "penyerahan" | "penarikan" | "kehilangan";
            nomor_awalan?: string | null;
            nomor_akhiran?: string | null;
            tahun_surat?: number | null;
            status: "draft" | "terunggah" | "selesai" | "kadaluarsa";
            bisa_unggah_file: boolean;
            bisa_hapus_file: boolean;
            bisa_ganti_file_selesai: boolean;
            bukan_baik: BukanBaik[];
            file: {
                nama: string | null;
                mime: string | null;
                ukuran: number | null;
            } | null;
            ditutup: { pada: string; oleh: string | null } | null;
        };
    } = $props();

    let previewOpen = $state(false);
    let unggahOpen = $state(false);
    let hapusOpen = $state(false);

    const dateTimeFormat = new Intl.DateTimeFormat("id-ID", {
        dateStyle: "medium",
        timeStyle: "short",
    });

    const tampilLihat = $derived(bast.file !== null && can("bast.view"));
    const tampilUnggah = $derived(
        (bast.bisa_unggah_file && can("bast.update")) ||
            (bast.bisa_ganti_file_selesai && can("bast.reupload")),
    );
    const tampilHapus = $derived(bast.bisa_hapus_file && can("bast.update"));
    // Printing is allowed in every status: the PDF for penyerahan and penarikan, the Word letter for kehilangan.
    const tampilCetak = $derived(can("bast.print"));
    const kehilangan = $derived(bast.tipe === "kehilangan");
</script>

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
                    Dokumen bertanda tangan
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

        {#if bast.ditutup}
            <div class="flex flex-col gap-0.5">
                <span class="text-xs text-muted-foreground">Selesai pada</span>
                <span class="font-medium">
                    {dateTimeFormat.format(new Date(bast.ditutup.pada))}
                </span>
                <span class="text-xs text-muted-foreground">
                    oleh {bast.ditutup.oleh ?? "-"}
                </span>
            </div>
        {/if}

        {#if tampilCetak || tampilUnggah || tampilLihat || tampilHapus}
            <div class="flex flex-wrap items-center gap-2">
                {#if tampilCetak}
                    {#if kehilangan}
                        <Button
                            href={BastSuratController.kehilangan.url(bast.id)}
                            variant="outline"
                        >
                            <FileText />
                            Unduh Surat
                        </Button>
                    {:else}
                        <Button
                            href={BastPdfController.show.url(bast.id)}
                            target="_blank"
                            rel="noopener"
                            variant="outline"
                        >
                            <FileText />
                            Cetak PDF
                        </Button>
                    {/if}
                {/if}
                {#if tampilUnggah}
                    <Button
                        type="button"
                        variant="outline"
                        onclick={() => (unggahOpen = true)}
                    >
                        {#if bast.file}
                            <RefreshCw />
                            Ganti Dokumen
                        {:else}
                            <Upload />
                            Upload Dokumen
                        {/if}
                    </Button>
                {/if}
                {#if tampilLihat}
                    <Button
                        type="button"
                        variant="outline"
                        onclick={() => (previewOpen = true)}
                    >
                        <Eye />
                        Lihat Dokumen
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
                        Hapus Dokumen
                    </Button>
                {/if}
            </div>
        {/if}
    </div>
</div>

{#if tampilLihat}
    <BastBerkasPreviewDialog bind:open={previewOpen} {bast} />
{/if}
{#if tampilUnggah}
    <BastBerkasUploadDialog bind:open={unggahOpen} {bast} />
{/if}
{#if tampilHapus}
    <BastBerkasHapusDialog bind:open={hapusOpen} {bast} />
{/if}
