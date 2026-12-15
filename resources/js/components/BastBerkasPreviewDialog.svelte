<script lang="ts">
    import BastFileController from "@/actions/App/Http/Controllers/Distribusi/BastFileController";
    import PdfPreview from "@/components/PdfPreview.svelte";
    import { Button } from "@/components/ui/button";
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogHeader,
        DialogTitle,
    } from "@/components/ui/dialog";

    let {
        open = $bindable(false),
        bast,
        src,
    }: {
        open?: boolean;
        /** File address; defaults to the admin BAST file route. */
        src?: string;
        bast: {
            id: number;
            nomor_bast: string | null;
            file: {
                nama: string | null;
                mime: string | null;
                ukuran: number | null;
            } | null;
        };
    } = $props();

    const alamat = $derived(src ?? BastFileController.show.url(bast.id));
    const pdf = $derived(bast.file?.mime === "application/pdf");
    const gambar = $derived(bast.file?.mime?.startsWith("image/") ?? false);
</script>

<Dialog bind:open>
    <DialogContent
        class="max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)_auto] sm:max-w-3xl"
    >
        <DialogHeader>
            <DialogTitle>Berkas BAST</DialogTitle>
            <DialogDescription class="break-all">
                {bast.file?.nama ?? "-"} · {bast.nomor_bast ??
                    "Surat belum bernomor"}
            </DialogDescription>
        </DialogHeader>

        <div class="min-h-0 overflow-y-auto rounded-lg border bg-muted/30 p-2">
            {#if pdf}
                <PdfPreview src={alamat} />
            {:else if gambar}
                <img
                    src={alamat}
                    alt="Berkas BAST {bast.nomor_bast ?? 'belum bernomor'}"
                    class="mx-auto h-auto max-w-full rounded-md border bg-white"
                />
            {:else}
                <p class="py-10 text-center text-sm text-muted-foreground">
                    Jenis berkas ini tidak dapat ditampilkan di sini. Gunakan
                    tombol Buka di tab baru.
                </p>
            {/if}
        </div>

        <DialogFooter>
            <Button
                type="button"
                variant="outline"
                onclick={() => (open = false)}
            >
                Tutup
            </Button>
            <Button
                href={alamat}
                target="_blank"
                rel="noopener noreferrer"
                variant="outline"
            >
                Buka di tab baru
            </Button>
        </DialogFooter>
    </DialogContent>
</Dialog>
