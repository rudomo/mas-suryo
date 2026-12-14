<script lang="ts">
    import type {
        PDFDocumentLoadingTask,
        PDFDocumentProxy,
        RenderTask,
    } from "pdfjs-dist";
    import { Spinner } from "@/components/ui/spinner";
    import { loadPdfjs } from "@/lib/pdf";

    let { src }: { src: string } = $props();

    let wadah = $state<HTMLDivElement | null>(null);
    let lebar = $state(0);
    let dokumen = $state.raw<PDFDocumentProxy | null>(null);
    let memuat = $state(true);
    let galat = $state<string | null>(null);

    // 1. Fetch the file (same-origin, with the session) and open it.
    // 1. Fetch the file (same-origin, with the session) and open it.
    $effect(() => {
        const alamat = src;
        let batal = false;
        let tugas: PDFDocumentLoadingTask | null = null;

        memuat = true;
        galat = null;
        dokumen = null;

        (async () => {
            try {
                const [pdfjs, respons] = await Promise.all([
                    loadPdfjs(),
                    fetch(alamat, { credentials: "same-origin" }),
                ]);

                if (!respons.ok) {
                    throw new Error(`HTTP ${respons.status}`);
                }

                const data = new Uint8Array(await respons.arrayBuffer());

                if (batal) {
                    return;
                }

                tugas = pdfjs.getDocument({ data });

                const doc = await tugas.promise;

                if (batal) {
                    return;
                }

                dokumen = doc;
            } catch {
                if (!batal) {
                    galat =
                        "Berkas tidak dapat ditampilkan di sini. Gunakan tombol Buka di tab baru.";
                    memuat = false;
                }
            }
        })();

        return () => {
            batal = true;
            // Destroying the loading task also frees the document and its worker.
            void tugas?.destroy();
        };
    });

    // 2. Draw every page on a canvas the width of the container; redraw when the width changes.
    $effect(() => {
        const doc = dokumen;
        const target = wadah;
        const ukuran = lebar;

        if (!doc || !target || ukuran < 50) {
            return;
        }

        let batal = false;
        let aktif: RenderTask | null = null;

        target.replaceChildren();

        (async () => {
            try {
                const dpr = Math.min(window.devicePixelRatio || 1, 2);

                for (let nomor = 1; nomor <= doc.numPages; nomor++) {
                    const halaman = await doc.getPage(nomor);

                    if (batal) {
                        return;
                    }

                    const asli = halaman.getViewport({ scale: 1 });
                    const viewport = halaman.getViewport({
                        scale: (ukuran / asli.width) * dpr,
                    });

                    const canvas = document.createElement("canvas");
                    canvas.width = Math.floor(viewport.width);
                    canvas.height = Math.floor(viewport.height);
                    canvas.className =
                        "mb-3 block h-auto w-full rounded-md border bg-white shadow-xs";
                    target.appendChild(canvas);

                    aktif = halaman.render({ canvas, viewport });
                    await aktif.promise;
                    halaman.cleanup();

                    if (nomor === 1) {
                        memuat = false;
                    }
                }
            } catch (error) {
                const dibatalkan =
                    (error as { name?: string })?.name ===
                    "RenderingCancelledException";

                if (!batal && !dibatalkan) {
                    galat =
                        "Berkas tidak dapat ditampilkan di sini. Gunakan tombol Buka di tab baru.";
                    memuat = false;
                }
            }
        })();

        return () => {
            batal = true;
            aktif?.cancel();
        };
    });
</script>

<div class="relative">
    {#if galat}
        <p class="py-10 text-center text-sm text-muted-foreground">
            {galat}
        </p>
    {:else if memuat}
        <div
            class="flex items-center justify-center gap-2 py-10 text-sm text-muted-foreground"
        >
            <Spinner class="size-4" />
            Memuat berkas…
        </div>
    {/if}

    <div bind:this={wadah} bind:clientWidth={lebar} class="w-full"></div>
</div>
