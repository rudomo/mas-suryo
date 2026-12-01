import wasmUrl from "zxing-wasm/reader/zxing_reader.wasm?url";

let prepared = false;

/** Same character set the kode rules use: letters, digits, . / - _ (max 50). */
export function isValidKode(value: string): boolean {
    return /^[A-Za-z0-9./_-]{1,50}$/.test(value);
}

/**
 * Loads the scanner lazily (so pages without scanning never download it) and
 * points the decoder at the .wasm file bundled by Vite, so it works offline.
 */
export async function createQrDetector() {
    const { BarcodeDetector, prepareZXingModule } =
        await import("barcode-detector/ponyfill");

    if (!prepared) {
        prepareZXingModule({
            overrides: {
                locateFile: (path: string, prefix: string) =>
                    path.endsWith(".wasm") ? wasmUrl : prefix + path,
            },
        });
        prepared = true;
    }

    return new BarcodeDetector({ formats: ["qr_code"] });
}