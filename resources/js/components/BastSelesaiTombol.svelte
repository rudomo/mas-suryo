<script lang="ts">
    import { Form, router } from "@inertiajs/svelte";
    import Check from "@lucide/svelte/icons/check";
    import BastFileController from "@/actions/App/Http/Controllers/Distribusi/BastFileController";
    import { Alert, AlertDescription } from "@/components/ui/alert";
    import { Button } from "@/components/ui/button";
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogHeader,
        DialogTitle,
    } from "@/components/ui/dialog";
    import { Spinner } from "@/components/ui/spinner";
    import { can } from "@/lib/can";
    import { index as terpasangIndex } from "@/routes/distribusi/terpasang";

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
            bisa_diselesaikan: boolean;
            bukan_baik: BukanBaik[];
            tipe?: "penyerahan" | "penarikan" | "kehilangan";
            nomor_belum_diisi?: boolean;
        };
    } = $props();

    let open = $state(false);

    const tampil = $derived(can("bast.close") && bast.bisa_diselesaikan);
    const diblokir = $derived(bast.bukan_baik.length > 0);
    const kehilangan = $derived(bast.tipe === "kehilangan");
    // A kehilangan letter cannot be finished without its number.
    const tanpaNomor = $derived(
        kehilangan && (bast.nomor_belum_diisi === true || !bast.nomor_bast),
    );

    function lihatPerangkat() {
        open = false;
        router.visit(terpasangIndex({ query: { bast: bast.id } }).url);
    }
</script>

{#snippet daftarBukanBaik()}
    <ul class="list-disc space-y-0.5 pl-5 text-sm">
        {#each bast.bukan_baik as p (p.barang_id)}
            <li class="[overflow-wrap:anywhere]">
                {p.nama}
                {#if p.kode || p.serial}
                    <span class="font-mono text-xs">
                        ({p.kode || p.serial})
                    </span>
                {/if}
                : {p.kondisi ?? "-"}
            </li>
        {/each}
    </ul>
{/snippet}

{#snippet formSelesai(label: string, dinonaktifkan: boolean)}
    <Form
        {...BastFileController.selesai.form(bast.id)}
        class="grid gap-4"
        options={{ preserveScroll: true }}
        onSuccess={() => (open = false)}
    >
        {#snippet children({ errors, processing })}
            {#if errors.bast}
                <Alert variant="destructive">
                    <AlertDescription
                        class="text-destructive whitespace-pre-line"
                    >
                        {errors.bast}
                    </AlertDescription>
                </Alert>
            {/if}

            {#if errors.bast_blokir}
                <Alert variant="destructive">
                    <AlertDescription
                        class="text-destructive whitespace-pre-line"
                    >
                        {errors.bast_blokir}
                    </AlertDescription>
                    <Button
                        type="button"
                        variant="outline"
                        class="mt-3"
                        onclick={lihatPerangkat}
                    >
                        Lihat Perangkat
                    </Button>
                </Alert>
            {/if}

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    onclick={() => (open = false)}
                >
                    Batal
                </Button>
                <Button
                    type="submit"
                    disabled={processing || dinonaktifkan}
                    data-test="bast-selesai-submit-button"
                >
                    {#if processing}<Spinner class="size-4" />{/if}
                    {label}
                </Button>
            </DialogFooter>
        {/snippet}
    </Form>
{/snippet}

{#if tampil}
    <Button type="button" onclick={() => (open = true)}>
        <Check />
        Selesaikan
    </Button>

    <Dialog bind:open>
        <DialogContent class="sm:max-w-md">
            {#if kehilangan}
                {#if tanpaNomor}
                    <DialogHeader>
                        <DialogTitle>Nomor surat belum diisi</DialogTitle>
                        <DialogDescription>
                            Surat kehilangan tidak dapat diselesaikan sebelum
                            nomornya diisi.
                        </DialogDescription>
                    </DialogHeader>

                    <p class="text-sm text-muted-foreground">
                        Isi nomor urut surat lewat menu Edit (atau saat Upload
                        dan Selesai), lalu coba lagi.
                    </p>

                    {@render formSelesai("Selesaikan Surat", true)}
                {:else}
                    <DialogHeader>
                        <DialogTitle>Tandai surat sebagai Selesai?</DialogTitle>
                        <DialogDescription>
                            Periksa nomor surat berikut. Nomor tidak dapat
                            diubah setelah surat diselesaikan.
                        </DialogDescription>
                    </DialogHeader>

                    <p
                        class="rounded-xl border bg-muted/50 px-3 py-2 font-mono text-sm font-semibold break-all"
                    >
                        {bast.nomor_bast}
                    </p>

                    <ul class="list-disc space-y-2 pl-5 text-sm">
                        <li>
                            <span class="font-semibold">Terkunci:</span>
                            Data surat dan nomornya tidak dapat diubah lagi, serta
                            surat tidak dapat dihapus.
                        </li>
                        <li>
                            <span class="font-semibold">
                                Keluar dari Perangkat Terpasang:
                            </span>
                            Perangkat di surat ini tidak lagi terpasang di perangkat
                            daerah dan hanya muncul di Log Barang Hilang dengan kondisi
                            Hilang.
                        </li>
                        <li>
                            <span class="font-semibold">
                                Berkas Tertandatangani:
                            </span>
                            Hanya dapat diganti dengan menyertakan alasan. Versi
                            berkas sebelumnya akan diarsipkan di log (hanya dapat
                            diakses oleh Admin).
                        </li>
                    </ul>

                    {@render formSelesai("Selesaikan Surat", false)}
                {/if}
            {:else if diblokir}
                <DialogHeader>
                    <DialogTitle>BAST belum dapat diselesaikan</DialogTitle>
                    <DialogDescription>
                        Semua perangkat pada
                        <span class="font-mono font-medium break-all">
                            {bast.nomor_bast}
                        </span>
                        harus berkondisi Baik. Perangkat berikut belum:
                    </DialogDescription>
                </DialogHeader>

                {@render daftarBukanBaik()}

                <p class="text-sm text-muted-foreground">
                    Ubah kondisinya di Perangkat Terpasang. Mengubah kondisi
                    menghapus berkas yang sudah diunggah, jadi unggah ulang
                    berkasnya setelah itu.
                </p>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        onclick={() => (open = false)}
                    >
                        Tutup
                    </Button>
                    <Button type="button" onclick={lihatPerangkat}>
                        Lihat Perangkat
                    </Button>
                </DialogFooter>
            {:else}
                <DialogHeader>
                    <DialogTitle>Tandai BAST sebagai Selesai?</DialogTitle>
                    <DialogDescription>
                        {bast.nomor_bast}
                    </DialogDescription>
                </DialogHeader>

                <p class="font-mono text-xs break-all text-muted-foreground">
                    Setelah BAST diselesaikan, aturan berikut akan berlaku:
                </p>

                <ul class="list-disc space-y-2 pl-5 text-sm">
                    <li>
                        <span class="font-semibold">Terkunci:</span>
                        Data utama BAST tidak dapat diubah lagi, serta BAST tidak
                        dapat dihapus. Kondisi perangkat saat serah terima tetap
                        tercatat di BAST.
                    </li>
                    <li>
                        <span class="font-semibold">Dapat Diperbarui:</span>
                        Lokasi, koordinat, dan catatan perangkat tetap dapat diedit.
                        Kondisi perangkat dapat diubah lewat menu Ubah Kondisi dan
                        tercatat di riwayat kondisi.
                    </li>
                    <li>
                        <span class="font-semibold">
                            Berkas Tertandatangani:
                        </span>
                        Hanya dapat diganti dengan menyertakan alasan. Versi berkas
                        sebelumnya akan diarsipkan di log (hanya dapat diakses oleh
                        Admin).
                    </li>
                </ul>

                {@render formSelesai("Selesaikan BAST", false)}
            {/if}
        </DialogContent>
    </Dialog>
{/if}
