<script lang="ts">
    import { router } from "@inertiajs/svelte";
    import AppHead from "@/components/AppHead.svelte";
    import BastBerkasPreviewDialog from "@/components/BastBerkasPreviewDialog.svelte";
    import PicBastList from "@/components/PicBastList.svelte";
    import type { BastRow } from "@/components/PicBastList.svelte";
    import PicBastController from "@/actions/App/Http/Controllers/Pic/PicBastController";
    import PicPortalController from "@/actions/App/Http/Controllers/Pic/PicPortalController";

    type ValueOption = { value: string; label: string };
    type PdOption = { id: number; nama: string };
    type BastPage = {
        data: BastRow[];
        total: number;
        current_page: number;
        per_page: number;
    };

    let {
        akun,
        pic,
        mismatch,
        keycloakPd,
        basts,
        bastsPd,
        pdSekarang,
        filters,
        tipeOptions,
        pdOptions,
    }: {
        akun: {
            name: string;
            jabatan: string;
        };
        pic: {
            jabatan: string | null;
            perangkat_daerah_nama: string | null;
        } | null;
        mismatch: boolean;
        keycloakPd: string | null;
        /** List 1: BAST atas nama PIC (any perangkat daerah, history included). */
        basts: BastPage;
        /** List 2: BAST at the current perangkat daerah that are not under the PIC's name. */
        bastsPd: BastPage;
        /** Name of the current perangkat daerah; null hides list 2. */
        pdSekarang: string | null;
        filters: { tipe: string; pd: string; tipe_pd: string };
        tipeOptions: ValueOption[];
        /** List 1 only; empty unless the PIC has BASTs under more than one perangkat daerah. */
        pdOptions: PdOption[];
    } = $props();

    /* ---------- lists: the server filters and pages, the URL holds the state ---------- */
    let tipeFilter = $state(filters.tipe || "all");
    let pdFilter = $state(filters.pd || "all");
    let tipePdFilter = $state(filters.tipe_pd || "all");

    let previewRow = $state<BastRow | null>(null);
    let previewOpen = $state(false);

    /** Reload both lists; a list not named keeps its current page. */
    function load(opts: { page?: number; pagePd?: number } = {}) {
        const page = opts.page ?? basts.current_page;
        const pagePd = opts.pagePd ?? bastsPd.current_page;
        const params: Record<string, string | number> = {};

        if (tipeFilter !== "all") params.tipe = tipeFilter;
        if (pdFilter !== "all") params.pd = pdFilter;
        if (tipePdFilter !== "all") params.tipe_pd = tipePdFilter;
        if (page > 1) params.page = page;
        if (pagePd > 1) params.page_pd = pagePd;

        router.get(PicPortalController.index.url(), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: [
                "basts",
                "bastsPd",
                "pdSekarang",
                "filters",
                "tipeOptions",
                "pdOptions",
            ],
        });
    }

    function bukaPreview(row: BastRow) {
        previewRow = row;
        previewOpen = true;
    }
</script>

<AppHead title="Portal PIC" />

<div class="space-y-3">
    <section class="rounded-2xl border bg-card p-4 shadow-xs">
        <p class="text-xs text-muted-foreground">Selamat datang,</p>
        <h1 class="mt-0.5 text-lg leading-snug font-semibold">{akun.name}</h1>
        {#if pic}
            <p class="mt-1 text-xs leading-snug text-muted-foreground">
                <!-- {akun.jabatan ?? "PIC"} di  -->
                <!-- {keycloakPd ?? pic.perangkat_daerah_nama ?? "-"} -->
            </p>
            <p
                class="mt-3 border-t pt-3 text-sm leading-relaxed text-muted-foreground"
            >
                Anda masuk sebagai PIC perangkat jaringan Kominfo di
                <span class="font-medium text-foreground">
                    {pic.perangkat_daerah_nama ?? "-"}
                </span>.
            </p>
        {:else}
            <p class="mt-1 text-sm leading-snug text-muted-foreground">
                Anda belum terdaftar sebagai PIC di perangkat daerah mana pun.
            </p>
        {/if}
    </section>

    {#if mismatch}
        <section
            class="space-y-1.5 rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm leading-relaxed shadow-xs"
        >
            <p>
                Sepertinya Anda sudah tidak lagi di
                <span class="font-semibold">
                    {pic?.perangkat_daerah_nama ?? "-"}
                </span>, silakan konfirmasi dengan petugas Kominfo untuk
                melakukan perubahan data.
            </p>
        </section>
    {/if}

    <PicBastList
        judul="BAST atas nama Anda"
        kosongText="Belum ada BAST atas nama Anda. Dokumen BAST atas nama Anda akan tampil di sini."
        {basts}
        {tipeOptions}
        {pdOptions}
        bind:tipeFilter
        bind:pdFilter
        onfilter={() => load({ page: 1 })}
        onpage={(page) => load({ page })}
        onpreview={bukaPreview}
    />

    {#if pdSekarang}
        <PicBastList
            judul={`BAST lainnya di ${pdSekarang}`}
            kosongText={`Belum ada BAST lain di ${pdSekarang}.`}
            basts={bastsPd}
            {tipeOptions}
            bind:tipeFilter={tipePdFilter}
            onfilter={() => load({ pagePd: 1 })}
            onpage={(pagePd) => load({ pagePd })}
            onpreview={bukaPreview}
        />
    {/if}
</div>

{#if previewRow?.file}
    <BastBerkasPreviewDialog
        bind:open={previewOpen}
        src={PicBastController.berkas.url(previewRow.id)}
        bast={{
            id: previewRow.id,
            nomor_bast: previewRow.nomor_bast,
            file: previewRow.file,
        }}
    />
{/if}
