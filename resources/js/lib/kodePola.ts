// Browser copy of KodeFormat::renderPola() / polaErrors(), used only for the live preview.
// The server stays the authority and validates again on save.

const MAX_PANJANG = 50;
const TOKEN = /\{([^{}]+)\}/g;

export function bersihkanPola(pola: string): string {
    return pola.replace(/\s+/g, '');
}

export function renderPola(
    pola: string,
    nomor: number,
    tanggal: Date = new Date(),
): string {
    const bagian = [...pola.matchAll(TOKEN)].map(([, isi]) => {
        if (isi === 'Y') return String(tanggal.getFullYear());
        if (isi === 'n') return String(nomor);
        if (isi.startsWith('n:')) {
            return String(nomor).padStart(Number(isi.slice(2)), '0');
        }
        if (isi.startsWith('t:')) return isi.slice(2);

        return '';
    });

    return bagian.join('.');
}

export function polaErrors(pola: string): string[] {
    if (!/^(?:\{[^{}]+\})+$/.test(pola)) {
        return ['Pola hanya boleh berisi token, misalnya {t:405.18}{n:5}{Y}.'];
    }

    const errors: string[] = [];
    let jumlahNomor = 0;

    for (const [, isi] of pola.matchAll(TOKEN)) {
        const nomor = /^n(?::(\d{1,2}))?$/.exec(isi);
        const teks = /^t:(.+)$/.exec(isi);

        if (nomor) {
            jumlahNomor++;

            if (nomor[1] !== undefined) {
                const lebar = Number(nomor[1]);

                if (lebar < 1 || lebar > 12) {
                    errors.push('Lebar {n:angka} harus antara 1 dan 12 digit.');
                }
            }
        } else if (teks) {
            if (!/^[A-Za-z0-9._/-]+$/.test(teks[1])) {
                errors.push(
                    'Teks tetap {t:...} hanya boleh berisi huruf, angka, titik, garis miring, strip, dan garis bawah.',
                );
            }
        } else if (isi !== 'Y') {
            errors.push(
                'Token tidak dikenal. Gunakan {t:teks}, {n}, {n:5}, atau {Y}.',
            );
        }
    }

    if (jumlahNomor !== 1) {
        errors.push(
            'Pola harus memuat tepat satu token nomor urut {n} atau {n:5}.',
        );
    }

    if (
        errors.length === 0 &&
        renderPola(pola, 4294967295).length > MAX_PANJANG
    ) {
        errors.push(`Kode terlalu panjang (maksimum ${MAX_PANJANG} karakter).`);
    }

    return [...new Set(errors)];
}
