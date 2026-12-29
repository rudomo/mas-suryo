type PdfJs = typeof import('pdfjs-dist/legacy/build/pdf.mjs');

let muat: Promise<PdfJs> | null = null;

/**
 * Loads pdf.js (legacy build, works on older phones) and its worker only when a PDF is
 * previewed, so the other pages do not carry it.
 */
export function loadPdfjs(): Promise<PdfJs> {
    muat ??= (async () => {
        const [pdfjs, worker] = await Promise.all([
            import('pdfjs-dist/legacy/build/pdf.mjs'),
            import('pdfjs-dist/legacy/build/pdf.worker.min.mjs?url'),
        ]);

        pdfjs.GlobalWorkerOptions.workerSrc = worker.default;

        return pdfjs;
    })().catch((error) => {
        // Allow another try after a failed load.
        muat = null;

        throw error;
    });

    return muat;
}
