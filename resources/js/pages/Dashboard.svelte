<script module lang="ts">
    import { dashboard } from "@/routes";

    export const layout = {
        breadcrumbs: [
            {
                title: "Dashboard",
                href: dashboard(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link } from "@inertiajs/svelte";
    import AppHead from "@/components/AppHead.svelte";
    import KondisiBadge from "@/components/KondisiBadge.svelte";
    import { Badge } from "@/components/ui/badge";
    import { can } from "@/lib/can";
    import { index as terpasangIndex } from "@/routes/distribusi/terpasang";
    import { index as gudangIndex } from "@/routes/gudang/perangkat";
    import { index as kondisiIndex } from "@/routes/log/kondisi_perangkat";

    type Daftar = {
        total: number;
        items: { judul: string; keterangan: string; url: string }[];
    } | null;

    let {
        kartu,
        kondisi,
        kategori,
        perhatian,
    }: {
        kartu: {
            total: number | null;
            gudang: number | null;
            terpasang: { jumlah: number; pd: number } | null;
        };
        kondisi: { nama: string; jumlah: number }[] | null;
        kategori: { nama: string; terpasang: number; gudang: number }[] | null;
        perhatian: { bast: Daftar; hilang: Daftar; stok: Daftar };
    } = $props();

    const BAR: Record<string, string> = {
        Baik: "bg-emerald-600",
        Rusak: "bg-amber-500",
        "Rusak Total": "bg-rose-500",
        Hilang: "bg-slate-500",
    };
    const PD_BAR = "bg-[#15803d] dark:bg-[#16a34a]";
    const GUDANG_BAR = "bg-[#0ea5e9] dark:bg-[#0284c7]";

    const jumlahKondisi = (nama: string) =>
        kondisi?.find((k) => k.nama === nama)?.jumlah ?? 0;

    const cards = $derived(
        [
            kartu.total !== null && {
                label: "Total Perangkat",
                nilai: kartu.total,
                catatan: "Semua perangkat terdata",
                url: gudangIndex().url,
            },
            kartu.gudang !== null && {
                label: "Di Gudang",
                nilai: kartu.gudang,
                catatan: "Tersimpan di gudang",
                url: gudangIndex().url,
            },
            kartu.terpasang !== null && {
                label: "Terpasang",
                nilai: kartu.terpasang.jumlah,
                catatan: `Di ${kartu.terpasang.pd} perangkat daerah`,
                url: terpasangIndex().url,
            },
            kondisi !== null && {
                label: "Kondisi Baik",
                nilai: jumlahKondisi("Baik"),
                catatan: `${jumlahKondisi("Rusak") + jumlahKondisi("Rusak Total")} rusak`,
                url: can("riwayat_kondisi.view") ? kondisiIndex().url : null,
            },
        ].filter((c) => c !== false),
    );

    const daftar = $derived(
        [
            { judul: "BAST belum selesai", data: perhatian.bast },
            { judul: "Perangkat hilang", data: perhatian.hilang },
            { judul: "Stok menipis", data: perhatian.stok },
        ].flatMap((d) => (d.data ? [{ judul: d.judul, ...d.data }] : [])),
    );

    const maxKondisi = $derived(
        Math.max(1, ...(kondisi ?? []).map((k) => k.jumlah)),
    );
    const maxKategori = $derived(
        Math.max(1, ...(kategori ?? []).map((k) => k.terpasang + k.gudang)),
    );
    const kosong = $derived(
        cards.length === 0 && daftar.length === 0 && kondisi === null,
    );
</script>

<AppHead title="Dashboard" />

{#snippet card(label: string, nilai: number, catatan: string)}
    <p class="text-xs font-semibold text-muted-foreground">{label}</p>
    <p class="mt-1 text-2xl font-bold">{nilai}</p>
    <p class="text-xs text-muted-foreground">{catatan}</p>
{/snippet}

<div class="flex flex-1 flex-col gap-4 p-4">
    {#if kosong}
        <p class="text-sm text-muted-foreground">
            Belum ada ringkasan yang dapat ditampilkan untuk akun ini.
        </p>
    {/if}

    {#if cards.length > 0}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            {#each cards as c (c.label)}
                {#if c.url}
                    <Link
                        href={c.url}
                        class="rounded-2xl border bg-card p-4 shadow-xs transition hover:border-primary"
                    >
                        {@render card(c.label, c.nilai, c.catatan)}
                    </Link>
                {:else}
                    <div class="rounded-2xl border bg-card p-4 shadow-xs">
                        {@render card(c.label, c.nilai, c.catatan)}
                    </div>
                {/if}
            {/each}
        </div>
    {/if}

    {#if daftar.length > 0}
        <section class="space-y-2">
            <h2 class="text-sm font-bold">Perlu perhatian</h2>
            <div class="grid items-start gap-4 lg:grid-cols-3">
                {#each daftar as d (d.judul)}
                    <div class="rounded-2xl border bg-card p-4 shadow-xs">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold">{d.judul}</h3>
                            <Badge variant="secondary">{d.total}</Badge>
                        </div>
                        <ul class="mt-2 divide-y">
                            {#each d.items as item, i (i)}
                                <li>
                                    <Link
                                        href={item.url}
                                        class="block rounded-md py-2 [overflow-wrap:anywhere] hover:bg-muted"
                                    >
                                        <span class="block text-sm"
                                            >{item.judul}</span
                                        >
                                        <span
                                            class="block text-xs text-muted-foreground"
                                            >{item.keterangan}</span
                                        >
                                    </Link>
                                </li>
                            {:else}
                                <li class="py-2 text-xs text-muted-foreground">
                                    Tidak ada.
                                </li>
                            {/each}
                        </ul>
                        {#if d.total > d.items.length}
                            <p class="text-xs text-muted-foreground">
                                dan {d.total - d.items.length} lainnya
                            </p>
                        {/if}
                    </div>
                {/each}
            </div>
        </section>
    {/if}

    {#if kondisi !== null && kategori !== null}
        <div class="grid items-start gap-4 lg:grid-cols-2">
            <section class="rounded-2xl border bg-card p-4 shadow-xs">
                <h2 class="text-sm font-bold">Kondisi perangkat</h2>
                <ul class="mt-3 space-y-3">
                    {#each kondisi as k (k.nama)}
                        <li>
                            <div class="flex items-center justify-between">
                                <KondisiBadge nama={k.nama} />
                                <span class="text-sm font-semibold"
                                    >{k.jumlah}</span
                                >
                            </div>
                            <div class="mt-1 h-2 rounded-full bg-muted">
                                <div
                                    class="h-full rounded-full {BAR[k.nama] ??
                                        'bg-slate-400'}"
                                    style="width: {(k.jumlah / maxKondisi) *
                                        100}%"
                                ></div>
                            </div>
                        </li>
                    {:else}
                        <li class="text-xs text-muted-foreground">
                            Belum ada perangkat.
                        </li>
                    {/each}
                </ul>
            </section>

            <section class="rounded-2xl border bg-card p-4 shadow-xs">
                <h2 class="text-sm font-bold">Per kategori</h2>
                <div class="mt-2 flex gap-4 text-xs text-muted-foreground">
                    <span class="flex items-center gap-1.5">
                        <span class="size-2.5 rounded-sm {PD_BAR}"></span>
                        Di PD
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="size-2.5 rounded-sm {GUDANG_BAR}"></span>
                        Di Gudang
                    </span>
                </div>
                <ul class="mt-3 space-y-3">
                    {#each kategori as k (k.nama)}
                        <li title="{k.terpasang} di PD, {k.gudang} di Gudang">
                            <div
                                class="flex items-center justify-between gap-2 text-sm"
                            >
                                <span class="truncate">{k.nama}</span>
                                <span class="whitespace-nowrap"
                                    >{k.terpasang} PD · {k.gudang} Gudang</span
                                >
                            </div>
                            <div class="mt-1 flex h-2 gap-0.5">
                                {#if k.terpasang > 0}
                                    <div
                                        class="h-full rounded-sm {PD_BAR}"
                                        style="width: {(k.terpasang /
                                            maxKategori) *
                                            100}%"
                                    ></div>
                                {/if}
                                {#if k.gudang > 0}
                                    <div
                                        class="h-full rounded-sm {GUDANG_BAR}"
                                        style="width: {(k.gudang /
                                            maxKategori) *
                                            100}%"
                                    ></div>
                                {/if}
                            </div>
                        </li>
                    {:else}
                        <li class="text-xs text-muted-foreground">
                            Belum ada perangkat.
                        </li>
                    {/each}
                </ul>
            </section>
        </div>
    {/if}
</div>
