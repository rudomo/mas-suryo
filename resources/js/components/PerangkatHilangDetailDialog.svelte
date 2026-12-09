<script lang="ts">
    import CategoryIcon from "@/components/CategoryIcon.svelte";
    import HilangStatusBadge from "@/components/HilangStatusBadge.svelte";
    import KondisiBadge from "@/components/KondisiBadge.svelte";
    import { Button } from "@/components/ui/button";
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogHeader,
        DialogTitle,
    } from "@/components/ui/dialog";

    type Item = {
        id: number;
        barang_nama: string;
        barang_kode: string | null;
        barang_serial: string | null;
        kategori_nama: string | null;
        kategori_icon: string | null;
        hilang_di: string;
        hilang_di_nama: string | null;
        tanggal_hilang: string;
        lokasi: string | null;
        kronologi: string | null;
        nomor_surat: string | null;
        dicatat_oleh: string | null;
        ditemukan: boolean;
        ditemukan_at: string | null;
        kondisi_ditemukan: string | null;
        catatan_ditemukan: string | null;
        ditemukan_oleh: string | null;
    };

    let {
        open = $bindable(false),
        row,
    }: {
        open?: boolean;
        row: Item | null;
    } = $props();

    const dateFormat = new Intl.DateTimeFormat("id-ID", {
        day: "numeric",
        month: "long",
        year: "numeric",
    });

    function fmtDate(iso: string | null) {
        if (!iso) return "-";

        const [y, m, d] = iso.split("-").map(Number);

        return dateFormat.format(new Date(y, m - 1, d));
    }
</script>

<Dialog bind:open>
    <DialogContent
        class="max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)] sm:max-w-lg"
    >
        <DialogHeader>
            <DialogTitle>Detail Barang Hilang</DialogTitle>
            <DialogDescription>
                Catatan lengkap kehilangan perangkat.
            </DialogDescription>
        </DialogHeader>

        {#if row}
            <div class="flex min-h-0 flex-col gap-4">
                <!-- Only this body scrolls; the header above and the footer below stay put. -->
                <div class="-m-1 min-h-0 flex-1 space-y-4 overflow-y-auto p-1">
                    <div class="flex items-center gap-3 rounded-lg border p-3">
                        <CategoryIcon
                            icon={row.kategori_icon}
                            tipe="non_consumable"
                        />
                        <div class="min-w-0">
                            <div
                                class="leading-snug font-semibold [overflow-wrap:anywhere]"
                            >
                                {row.barang_nama}
                            </div>
                            <div class="text-xs text-muted-foreground">
                                {row.kategori_nama ?? "-"}
                            </div>
                        </div>
                    </div>

                    <dl class="grid gap-2.5 rounded-lg border p-3 text-sm">
                        <div class="flex flex-col gap-0.5">
                            <dt class="text-xs text-muted-foreground">
                                Serial Number
                            </dt>
                            <dd
                                class="font-mono font-medium [overflow-wrap:anywhere]"
                            >
                                {row.barang_serial ?? "-"}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <dt class="text-xs text-muted-foreground">
                                Kode Barang
                            </dt>
                            <dd
                                class="font-mono font-medium [overflow-wrap:anywhere]"
                            >
                                {row.barang_kode ?? "-"}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <dt class="text-xs text-muted-foreground">
                                Hilang di
                            </dt>
                            <dd class="font-medium [overflow-wrap:anywhere]">
                                {row.hilang_di_nama ?? row.hilang_di}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <dt class="text-xs text-muted-foreground">
                                Tanggal Hilang
                            </dt>
                            <dd class="font-medium">
                                {fmtDate(row.tanggal_hilang)}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <dt class="text-xs text-muted-foreground">
                                Lokasi
                            </dt>
                            <dd class="font-medium [overflow-wrap:anywhere]">
                                {row.lokasi ?? "-"}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <dt class="text-xs text-muted-foreground">
                                Kronologi
                            </dt>
                            <dd
                                class="font-medium whitespace-pre-line [overflow-wrap:anywhere]"
                            >
                                {row.kronologi ?? "-"}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <dt class="text-xs text-muted-foreground">
                                Nomor Surat Kehilangan
                            </dt>
                            <dd
                                class="font-mono font-medium [overflow-wrap:anywhere]"
                            >
                                {row.nomor_surat ?? "-"}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <dt class="text-xs text-muted-foreground">
                                Dicatat oleh
                            </dt>
                            <dd class="font-medium">
                                {row.dicatat_oleh ?? "-"}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-xs text-muted-foreground">
                                Status
                            </dt>
                            <dd>
                                <HilangStatusBadge ditemukan={row.ditemukan} />
                            </dd>
                        </div>
                    </dl>

                    {#if row.ditemukan}
                        <dl class="grid gap-2.5 rounded-lg border p-3 text-sm">
                            <div class="flex flex-col gap-0.5">
                                <dt class="text-xs text-muted-foreground">
                                    Tanggal Ditemukan
                                </dt>
                                <dd class="font-medium">
                                    {fmtDate(row.ditemukan_at)}
                                </dd>
                            </div>
                            <div class="flex flex-col gap-1">
                                <dt class="text-xs text-muted-foreground">
                                    Kondisi saat ditemukan
                                </dt>
                                <dd>
                                    {#if row.kondisi_ditemukan}
                                        <KondisiBadge
                                            nama={row.kondisi_ditemukan}
                                        />
                                    {:else}
                                        -
                                    {/if}
                                </dd>
                            </div>
                            <div class="flex flex-col gap-0.5">
                                <dt class="text-xs text-muted-foreground">
                                    Ditandai oleh
                                </dt>
                                <dd class="font-medium">
                                    {row.ditemukan_oleh ?? "-"}
                                </dd>
                            </div>
                            <div class="flex flex-col gap-0.5">
                                <dt class="text-xs text-muted-foreground">
                                    Catatan
                                </dt>
                                <dd
                                    class="font-medium whitespace-pre-line [overflow-wrap:anywhere]"
                                >
                                    {row.catatan_ditemukan ?? "-"}
                                </dd>
                            </div>
                        </dl>
                    {/if}
                </div>

                <DialogFooter class="shrink-0">
                    <Button
                        type="button"
                        variant="outline"
                        onclick={() => (open = false)}
                    >
                        Tutup
                    </Button>
                </DialogFooter>
            </div>
        {/if}
    </DialogContent>
</Dialog>
