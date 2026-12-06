export function formatUkuran(byte: number | null): string {
    if (byte === null) {
        return "-";
    }

    if (byte < 1024 * 1024) {
        return `${Math.max(1, Math.round(byte / 1024))} KB`;
    }

    return `${(byte / (1024 * 1024)).toFixed(1)} MB`;
}