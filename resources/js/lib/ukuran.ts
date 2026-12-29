export function formatUkuran(byte: number | null): string {
    if (byte === null) {
        return '-';
    }

    if (byte < 1024 * 1024) {
        return `${Math.max(1, Math.round(byte / 1024))} KB`;
    }

    return `${(byte / (1024 * 1024)).toFixed(1)} MB`;
}

export function getExtension(filename: string | null | undefined): string {
    if (!filename) {
        return '-';
    }

    const lastDot = filename.lastIndexOf('.');
    if (lastDot <= 0 || lastDot === filename.length - 1) {
        return '-';
    }

    return filename.slice(lastDot + 1).toUpperCase();
}
