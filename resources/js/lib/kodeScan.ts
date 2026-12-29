import wasmUrl from 'zxing-wasm/reader/zxing_reader.wasm?url';

let prepared = false;

/** Same character set the kode rules use: letters, digits, . / - _ (max 50). */
export function isValidKode(value: string): boolean {
    return /^[A-Za-z0-9./_-]{1,50}$/.test(value);
}

/** Serial numbers are free-form: any printable text, up to 100 characters. */
export function isValidSerial(value: string): boolean {
    return (
        value.length >= 1 &&
        value.length <= 100 &&
        [...value].every((char) => char.charCodeAt(0) >= 32)
    );
}

/**
 * The items for which any of the given fields equals the scanned text (trimmed,
 * case-insensitive). Pickers use it so that exactly one hit selects the item, and
 * anything else is left to the select's own filter.
 */
export function findByScan<T>(
    items: T[],
    scanned: string,
    fields: (item: T) => (string | null | undefined)[],
): T[] {
    const needle = scanned.trim().toLowerCase();

    if (needle === '') {
        return [];
    }

    return items.filter((item) =>
        fields(item).some(
            (field) => (field ?? '').trim().toLowerCase() === needle,
        ),
    );
}

/**
 * Loads the scanner lazily (so pages without scanning never download it) and
 * points the decoder at the .wasm file bundled by Vite, so it works offline.
 */
export async function createQrDetector() {
    const { BarcodeDetector, prepareZXingModule } =
        await import('barcode-detector/ponyfill');

    if (!prepared) {
        prepareZXingModule({
            overrides: {
                locateFile: (path: string, prefix: string) =>
                    path.endsWith('.wasm') ? wasmUrl : prefix + path,
            },
        });
        prepared = true;
    }

    return new BarcodeDetector({ formats: ['qr_code'] });
}
