/**
 * Helpers for the PIC invite link dialog: copy, QR to PNG, download, share.
 */

/** Copy text. Falls back to selecting `fallbackEl` where the Clipboard API is unavailable (plain http). */
export async function copyText(
    text: string,
    fallbackEl?: HTMLInputElement | null,
): Promise<boolean> {
    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(text);

            return true;
        }
    } catch {
        // use the fallback below
    }

    const el = fallbackEl ?? document.createElement('textarea');

    if (!fallbackEl) {
        el.value = text;
        el.setAttribute('readonly', '');
        el.style.position = 'fixed';
        el.style.opacity = '0';
        document.body.appendChild(el);
    }

    el.select();

    let ok = false;

    try {
        ok = document.execCommand('copy');
    } catch {
        ok = false;
    }

    if (!fallbackEl) {
        el.remove();
    }

    return ok;
}

/** Render the QR <svg> to a PNG: white background and a quiet margin so it scans from a screenshot. */
export async function svgToPngBlob(
    svg: SVGSVGElement,
    size = 1024,
): Promise<Blob> {
    const margin = Math.round(size * 0.08);
    const inner = size - margin * 2;

    const clone = svg.cloneNode(true) as SVGSVGElement;
    clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
    clone.setAttribute('width', String(inner));
    clone.setAttribute('height', String(inner));
    clone.setAttribute('shape-rendering', 'crispEdges');
    clone.removeAttribute('class');

    if (!clone.getAttribute('viewBox')) {
        const box = svg.getBBox();
        clone.setAttribute(
            'viewBox',
            `${box.x} ${box.y} ${box.width} ${box.height}`,
        );
    }

    const markup = new XMLSerializer().serializeToString(clone);
    const url = URL.createObjectURL(
        new Blob([markup], { type: 'image/svg+xml;charset=utf-8' }),
    );

    try {
        const image = await new Promise<HTMLImageElement>((resolve, reject) => {
            const img = new Image();
            img.onload = () => resolve(img);
            img.onerror = () => reject(new Error('Gagal membuat gambar QR.'));
            img.src = url;
        });

        const canvas = document.createElement('canvas');
        canvas.width = size;
        canvas.height = size;

        const ctx = canvas.getContext('2d');

        if (!ctx) {
            throw new Error('Gagal membuat gambar QR.');
        }

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, size, size);
        ctx.drawImage(image, margin, margin, inner, inner);

        return await new Promise<Blob>((resolve, reject) => {
            canvas.toBlob(
                (blob) =>
                    blob
                        ? resolve(blob)
                        : reject(new Error('Gagal membuat gambar QR.')),
                'image/png',
            );
        });
    } finally {
        URL.revokeObjectURL(url);
    }
}

export function downloadBlob(blob: Blob, filename: string): void {
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

/** True when the browser can share an image file (mostly phones, HTTPS only). */
export function canShareImages(): boolean {
    if (typeof navigator === 'undefined' || !navigator.canShare) {
        return false;
    }

    try {
        return navigator.canShare({
            files: [new File([], 'a.png', { type: 'image/png' })],
        });
    } catch {
        return false;
    }
}
