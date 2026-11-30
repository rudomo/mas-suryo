<script lang="ts">
    import { router } from "@inertiajs/svelte";
    import ArrowLeft from "@lucide/svelte/icons/arrow-left";
    import Printer from "@lucide/svelte/icons/printer";
    import SvgQR from "@svelte-put/qr/svg/QR.svelte";
    import AppHead from "@/components/AppHead.svelte";
    import { Button } from "@/components/ui/button";
    import { Input } from "@/components/ui/input";
    import { Label } from "@/components/ui/label";
    import { index } from "@/routes/master/print_label";

    let { kodes }: { kodes: string[] } = $props();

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

    $effect(() => {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(s));
        } catch {
            // storage unavailable: settings just won't be remembered
        }
    });

    const numericFields = [
        { key: "lebar", label: "Lebar label (mm)" },
        { key: "tinggi", label: "Tinggi label (mm)" },
        { key: "kolom", label: "Kolom" },
        { key: "jarak", label: "Jarak antar label (mm)" },
        { key: "atas", label: "Margin atas (mm)" },
        { key: "kiri", label: "Margin kiri (mm)" },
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

    const baris = $derived(
        Math.max(1, Math.floor((A4_H - 2 * atas + jarak) / (h + jarak))),
    );
    const perHalaman = $derived(kolom * baris);
    const lebarTotal = $derived(2 * kiri + kolom * w + (kolom - 1) * jarak);
    const qrSize = $derived(Math.max(8, h - 6));

    const halaman = $derived.by(() => {
        const out: string[][] = [];

        for (let i = 0; i < kodes.length; i += perHalaman) {
            out.push(kodes.slice(i, i + perHalaman));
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
            <div class="flex items-center gap-3">
                <Button variant="outline" onclick={() => router.get(index().url)}>
                    <ArrowLeft />
                    Kembali
                </Button>
                <p class="text-sm text-muted-foreground">
                    {kodes.length} label • {halaman.length} halaman • {perHalaman}
                    label per halaman
                </p>
            </div>
            <Button onclick={() => window.print()} data-test="print-sheet-button">
                <Printer />
                Cetak
            </Button>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-8">
            {#each numericFields as f (f.key)}
                <div class="grid gap-1">
                    <Label class="text-xs" for={`set-${f.key}`}>{f.label}</Label>
                    <Input
                        id={`set-${f.key}`}
                        type="number"
                        step="0.5"
                        class="h-8 font-mono text-xs"
                        bind:value={s[f.key]}
                    />
                </div>
            {/each}
            <div class="col-span-2 grid gap-1">
                <Label class="text-xs" for="set-teks">Teks atas</Label>
                <Input id="set-teks" class="h-8 text-xs" bind:value={s.teks} />
            </div>
            <label class="flex items-center gap-2 self-end pb-1.5 text-xs">
                <input type="checkbox" bind:checked={s.garis} />
                Garis tepi
            </label>
        </div>

        <p class="text-xs text-muted-foreground">
            Di dialog cetak browser: kertas A4, skala 100%, margin None. Cetak ke
            PDF juga bisa lewat tujuan "Save as PDF".
        </p>
        {#if lebarTotal > A4_W}
            <p class="text-xs text-red-600 dark:text-red-500">
                Lebar total {lebarTotal} mm melebihi lebar A4 ({A4_W} mm). Kurangi
                kolom, lebar, jarak, atau margin kiri.
            </p>
        {/if}
    </header>

    <!-- Sheets -->
    <div class="overflow-x-auto p-4 print:overflow-visible print:p-0">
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
                                <p class="text-[9pt] leading-tight font-semibold">
                                    {s.teks}
                                </p>
                                <p
                                    class="mt-[1mm] font-mono text-[13pt] leading-tight font-bold break-all"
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