<script module lang="ts">
    import { index } from "@/routes/distribusi/terpasang";

    export const layout = {
        breadcrumbs: [
            {
                title: "Perangkat Terpasang",
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import AppHead from "@/components/AppHead.svelte";

    type Stay = {
        id: number;
        barang_id: number;
        nama: string;
        serial: string | null;
        kode: string | null;
        kategori_nama: string;
        kategori_icon: string | null;
        kondisi_id: number;
        kondisi_nama: string;
        perangkat_daerah_id: number;
        perangkat_daerah_nama: string;
        lokasi_penempatan: string;
        pic_nama: string;
        pic_telp: string | null;
        tanggal_serah: string | null;
        bast_id: number;
        nomor_bast: string;
    };

    let {
        stays,
    }: {
        stays: {
            data: Stay[];
            total: number;
            current_page: number;
            per_page: number;
        };
    } = $props();
</script>

<AppHead title="Perangkat Terpasang" />

<div class="space-y-4 p-4">
    <p class="text-sm text-muted-foreground">
        Stage 3a check: {stays.total} perangkat terpasang.
    </p>
    <pre class="overflow-auto rounded-2xl border bg-card p-3 text-xs">{JSON.stringify(stays.data, null, 2)}</pre>
</div>