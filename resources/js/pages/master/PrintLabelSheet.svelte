<script lang="ts">
    import { router } from "@inertiajs/svelte";
    import ArrowLeft from "@lucide/svelte/icons/arrow-left";
    import Printer from "@lucide/svelte/icons/printer";
    import SlidersHorizontal from "@lucide/svelte/icons/sliders-horizontal";
    import SvgQR from "@svelte-put/qr/svg/QR.svelte";
    import { tick } from "svelte";
    import PrintLabelController from "@/actions/App/Http/Controllers/Master/PrintLabelController";
    import AppHead from "@/components/AppHead.svelte";
    import { Button } from "@/components/ui/button";
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogHeader,
        DialogTitle,
    } from "@/components/ui/dialog";
    import { Input } from "@/components/ui/input";
    import { Label } from "@/components/ui/label";
    import { index } from "@/routes/master/print_label";
    import { renderPola } from "@/lib/kodePola";

    let {
        mode,
        kodes = [],
        format = null,
    }: {
        /** pratinjau = new job, numbers not issued yet; tercatat = numbers already recorded. */
        mode: "pratinjau" | "tercatat";
        kodes?: string[];
        format?: { pola: string; nomor_berikutnya: number } | null;
    } = $props();

    /* ---------- settings (saved per browser; only a convenience) ---------- */
    const STORAGE_KEY = "mas-suryo:label-settings";
    const DEFAULTS = {
        lebar: 100,
        tinggi: 40,
        kolom: 2,
        jarak: 0,
        atas: 8.5,
        kiri: 5,
        teks: "Perangkat Kominfo",
        ukuranTeks: 9,
        ukuranKode: 13,
        garis: true,
    };
    type Settings = typeof DEFAULTS;

    function load(): Settings {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);

            return raw ? { ...DEFAULTS, ...JSON.parse(raw) } : { ...DEFAULTS };
        } catch {
            return { ...DEFAULTS };
        }
    }

    let s = $state<Settings>(load());

    // Open on desktop, closed on mobile so the label preview is visible there.
    let pengaturanTerbuka = $state(
        typeof window !== "undefined" &&
            window.matchMedia("(min-width: 768px)").matches,
    );

    $effect(() => {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(s));
        } catch {
            // storage unavailable: settings just won't be remembered
        }
    });

    const numericFields = [
        { key: "kolom", label: "Kolom" },
        { key: "lebar", label: "Lebar label (mm)" },
        { key: "tinggi", label: "Tinggi label (mm)" },
        { key: "jarak", label: "Jarak antar label (mm)" },
        { key: "atas", label: "Margin atas (mm)" },
        { key: "kiri", label: "Margin kiri (mm)" },
    ] as const;

    const fontFields = [
        { key: "ukuranTeks", label: "Ukuran teks atas (pt)" },
        { key: "ukuranKode", label: "Ukuran kode (pt)" },
    ] as const;

    /** Empty or invalid input falls back to the default instead of breaking the layout. */
    function num(value: unknown, fallback: number, min: number, max: number) {
        if (value === null || value === "" || !Number.isFinite(Number(value))) {
            return fallback;
        }

        return Math.min(max, Math.max(min, Number(value)));
    }

    /* ---------- A4 portrait geometry ---------- */
    const A4_W = 210;
    const A4_H = 297;

    const w = $derived(num(s.lebar, DEFAULTS.lebar, 20, 200));
    const h = $derived(num(s.tinggi, DEFAULTS.tinggi, 10, 280));
    const kolom = $derived(Math.round(num(s.kolom, DEFAULTS.kolom, 1, 6)));
    const jarak = $derived(num(s.jarak, DEFAULTS.jarak, 0, 20));
    const atas = $derived(num(s.atas, DEFAULTS.atas, 0, 50));
    const kiri = $derived(num(s.kiri, DEFAULTS.kiri, 0, 50));
    const ukuranTeks = $derived(num(s.ukuranTeks, DEFAULTS.ukuranTeks, 7, 30));
    const ukuranKode = $derived(num(s.ukuranKode, DEFAULTS.ukuranKode, 7, 30));

    const baris = $derived(
        Math.max(1, Math.floor((A4_H - 2 * atas + jarak) / (h + jarak))),
    );
    const perHalaman = $derived(kolom * baris);
    const lebarTotal = $derived(2 * kiri + kolom * w + (kolom - 1) * jarak);
    const qrSize = $derived(Math.max(8, h - 6));

    /* ---------- quantity (preview only): 10 to 100, default = one full page ---------- */
    const JUMLAH_MIN = 10;
    const JUMLAH_MAX = 100;

    function clampJumlah(value: number) {
        return Math.min(JUMLAH_MAX, Math.max(JUMLAH_MIN, Math.floor(value)));
    }

    let jumlah = $state<number | null>(clampJumlah(perHalaman));
    const qty = $derived(clampJumlah(Number(jumlah) || clampJumlah(perHalaman)));

    /** Preview kodes are built here; committed kodes come from the server. */
    const daftarKode = $derived.by(() => {
        if (mode === "tercatat") {
            return kodes;
        }

        if (!format) {
            return [];
        }

        return Array.from({ length: qty }, (_, i) =>
            renderPola(format.pola, format.nomor_berikutnya + i),
        );
    });

    const halaman = $derived.by(() => {
        const out: string[][] = [];

        for (let i = 0; i < daftarKode.length; i += perHalaman) {
            out.push(daftarKode.slice(i, i + perHalaman));
        }

        return out;
    });

    const sheetStyle = $derived(
        `width:${A4_W}mm;height:${A4_H}mm;padding:${atas}mm ${kiri}mm;box-sizing:border-box;overflow:hidden;` +
            `display:grid;grid-template-columns:repeat(${kolom}, ${w}mm);grid-auto-rows:${h}mm;` +
            `gap:${jarak}mm;align-content:start;justify-content:start;`,
    );
    const labelStyle = $derived(
        `width:${w}mm;height:${h}mm;box-sizing:border-box;` +
            (s.garis ? "border:0.2mm dashed #9ca3af;" : ""),
    );

    /* ---------- printing flow ---------- */
    let konfirmasiOpen = $state(false); // preview: confirm issuing the numbers
    let ulangOpen = $state(false); // committed: warn before printing the same labels again
    let menyimpan = $state(false);
    let pesanError = $state<string | null>(null);

    /** Wait for the dialog to unmount so its overlay does not end up on paper. */
    function cetakBrowser() {
        setTimeout(() => window.print(), 350);
    }

    function onCetak() {
        if (mode === "pratinjau") {
            pesanError = null;
            konfirmasiOpen = true;
        } else {
            ulangOpen = true;
        }
    }

    function simpanDanCetak() {
        if (!format || daftarKode.length === 0) {
            return;
        }

        menyimpan = true;
        pesanError = null;

        router.post(
            PrintLabelController.store().url,
            { jumlah: qty, kode_awal: daftarKode[0] },
            {
                preserveState: true,
                preserveScroll: true,
                onSuccess: async (page) => {
                    konfirmasiOpen = false;

                    // The server refused (numbers moved) and reloaded the preview: do not print.
                    if ((page.props as { mode?: string }).mode !== "tercatat") {
                        return;
                    }

                    await tick();
                    cetakBrowser();
                },
                onError: (errors) => {
                    konfirmasiOpen = false;
                    pesanError =
                        Object.values(errors)[0] ?? "Label gagal disimpan.";
                },
                onFinish: () => {
                    menyimpan = false;
                },
            },
        );
    }

    function printLagi() {
        ulangOpen = false;
        cetakBrowser();
    }

    function buatLabelBaru() {
        ulangOpen = false;
        router.get(PrintLabelController.sheet().url);
    }
</script>

<AppHead title="Cetak Label">
    {@html "<style>@page { size: A4 portrait; margin: 0; }</style>"}
</AppHead>

<div class="min-h-screen bg-muted/60 print:bg-white">
    <!-- Toolbar: screen only -->
    <header
        class="sticky top-0 z-10 space-y-3 border-b bg-background p-3 print:hidden"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-3">
                <Button variant="outline" onclick={() => router.get(index().url)}>
                    <ArrowLeft />
                    Kembali
                </Button>
            </div>
            <div class="flex items-center gap-2">
                <Button
                    variant="outline"
                    aria-label="Pengaturan label"
                    aria-expanded={pengaturanTerbuka}
                    onclick={() => (pengaturanTerbuka = !pengaturanTerbuka)}
                >
                    <SlidersHorizontal />
                    <span class="hidden md:inline">Pengaturan</span>
                </Button>
                <Button
                    onclick={onCetak}
                    disabled={daftarKode.length === 0}
                    data-test="print-sheet-button"
                >
                    <Printer />
                    Cetak
                </Button>
            </div>
        </div>
<!-- 
        {#if daftarKode.length > 0}
            <p
                class="font-mono text-xs break-all text-muted-foreground"
                data-test="kode-range"
            >
                {daftarKode[0]}{#if daftarKode.length > 1}
                    &nbsp;s/d&nbsp;{daftarKode[daftarKode.length - 1]}{/if}
            </p>
        {/if} -->

        <!-- {#if mode === "pratinjau"}
            <p
                class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-800 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-300"
            >
                Pratinjau: nomor belum tercatat dan lembar ini tidak bisa
                dicetak langsung dari browser. Atur label, lalu klik Cetak untuk
                mencatat nomor dan mencetak.
            </p>
        {:else}
            <p
                class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs leading-relaxed text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-950/40 dark:text-emerald-300"
            >
                Nomor sudah tercatat. Jangan cetak ulang label yang sama,
                kecuali percobaan print terakhir gagal.
            </p>
        {/if} -->

        {#if pesanError}
            <p class="text-xs text-red-600 dark:text-red-500">{pesanError}</p>
        {/if}

        {#if pengaturanTerbuka}
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-8">
             {#if mode === "pratinjau"}
                    <div class="grid gap-1">
                        <Label class="text-xs" for="set-jumlah">
                            Jumlah label
                        </Label>
                        <Input
                            id="set-jumlah"
                            type="number"
                            min={JUMLAH_MIN}
                            max={JUMLAH_MAX}
                            step={1}
                            class="h-8 font-mono text-xs"
                            bind:value={jumlah}
                        />
                    </div>
                {/if}
                {#each numericFields as f (f.key)}
                    <div class="grid gap-1">
                        <Label class="text-xs" for={`set-${f.key}`}>
                            {f.label}
                        </Label>
                        <Input
                            id={`set-${f.key}`}
                            type="number"
                            step="0.5"
                            class="h-8 font-mono text-xs"
                            bind:value={s[f.key]}
                        />
                    </div>
                {/each}
                <label class="flex items-center gap-2 self-end pb-1.5 text-xs">
                    <input type="checkbox" bind:checked={s.garis} />
                    Garis tepi
                </label>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-8">
                <div class="col-span-2 grid gap-1 lg:col-span-4">
                    <Label class="text-xs" for="set-teks">Teks atas</Label>
                    <Input id="set-teks" class="h-8 text-xs" bind:value={s.teks} />
                </div>
                {#each fontFields as f (f.key)}
                    <div class="grid gap-1">
                        <Label class="text-xs" for={`set-${f.key}`}>
                            {f.label}
                        </Label>
                        <Input
                            id={`set-${f.key}`}
                            type="number"
                            step="0.5"
                            min="7"
                            max="30"
                            class="h-8 font-mono text-xs"
                            bind:value={s[f.key]}
                        />
                    </div>
                {/each}
            </div>
        {/if}

        {#if mode !== "pratinjau"}
            <p class="text-xs text-emerald-800 dark:text-emerald-300">
                Nomor sudah tercetak. Jangan cetak ulang label yang sama,
                kecuali print gagal.
            </p>
        {/if}
        {#if lebarTotal > A4_W}
            <p class="text-xs text-red-600 dark:text-red-500">
                Lebar total {lebarTotal} mm melebihi lebar A4 ({A4_W} mm). Kurangi
                kolom, lebar, jarak, atau margin kiri.
            </p>
        {/if}
    </header>

    {#if mode === "pratinjau"}
        <p class="hidden p-6 text-sm print:block">
            Pratinjau belum tercatat dan tidak dapat dicetak langsung. Gunakan
            tombol Cetak di halaman.
        </p>
    {/if}

    <!-- Sheets (a preview is never printable) -->
    <div
        class="overflow-x-auto p-4 print:overflow-visible print:p-0 {mode ===
        'pratinjau'
            ? 'print:hidden'
            : ''}"
    >
        <div class="mx-auto flex w-fit flex-col gap-4 print:gap-0">
            {#each halaman as isi, i (i)}
                <section
                    class="bg-white text-black shadow-md print:shadow-none {i <
                    halaman.length - 1
                        ? 'print:break-after-page'
                        : ''}"
                    style={sheetStyle}
                >
                    {#each isi as kode (kode)}
                        <div
                            class="flex items-center gap-[3mm] px-[3mm]"
                            style={labelStyle}
                        >
                            <div
                                class="shrink-0"
                                style="width:{qrSize}mm;height:{qrSize}mm;"
                            >
                                <SvgQR
                                    data={kode}
                                    correction="Q"
                                    moduleFill="#000"
                                    anchorOuterFill="#000"
                                    anchorInnerFill="#000"
                                    class="size-full"
                                    style="shape-rendering:crispEdges;"
                                />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p
                                    class="leading-tight font-semibold"
                                    style="font-size:{ukuranTeks}pt;"
                                >
                                    {s.teks}
                                </p>
                                <p
                                    class="mt-[1mm] font-mono leading-tight font-bold break-all"
                                    style="font-size:{ukuranKode}pt;"
                                >
                                    {kode}
                                </p>
                            </div>
                        </div>
                    {/each}
                </section>
            {/each}
        </div>
    </div>
</div>

<!-- Preview: confirm issuing the numbers -->
<Dialog bind:open={konfirmasiOpen}>
    <DialogContent class="sm:max-w-md">
        <DialogHeader>
            <DialogTitle>Cetak Label?</DialogTitle>
            <DialogDescription>
                Label tidak dapat dicetak ulang untuk
                mencegah duplikasi stiker fisik aset. Cetak Sekarang?
            </DialogDescription>
        </DialogHeader>

        {#if daftarKode.length > 0}
            <div class="space-y-1.5 rounded-xl border bg-muted/50 p-4">
                <p
                    class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase"
                >
                    {daftarKode.length} label akan dicatat
                </p>
                <p class="font-mono text-xs font-bold break-all text-primary">
                    {daftarKode[0]}{#if daftarKode.length > 1}
                        &nbsp;s/d&nbsp;{daftarKode[daftarKode.length - 1]}{/if}
                </p>
            </div>
        {/if}

        <DialogFooter>
            <Button
                type="button"
                variant="outline"
                onclick={() => (konfirmasiOpen = false)}
            >
                Batal
            </Button>
            <Button
                type="button"
                disabled={menyimpan}
                onclick={simpanDanCetak}
                data-test="confirm-print-button"
            >
                <Printer />
                Cetak Sekarang
            </Button>
        </DialogFooter>
    </DialogContent>
</Dialog>

<!-- Committed: warn before printing the same labels again -->
<Dialog bind:open={ulangOpen}>
    <DialogContent class="sm:max-w-md">
        <DialogHeader>
            <DialogTitle>Cetak ulang label yang sama?</DialogTitle>
            <DialogDescription>
                Jangan cetak ulang label yang sama untuk mencegah duplikat kode
                perangkat. Lanjut cetak jika percobaan print terakhir gagal.
                Jika ingin cetak label baru, klik buat label baru.
            </DialogDescription>
        </DialogHeader>

        <DialogFooter>
            <Button
                type="button"
                variant="ghost"
                onclick={() => (ulangOpen = false)}
            >
                Batal
            </Button>
            <Button type="button" onclick={buatLabelBaru}>
                Buat label baru
            </Button>
            <Button type="button" variant="outline" onclick={printLagi}>
                Print lagi
            </Button>
        </DialogFooter>
    </DialogContent>
</Dialog>