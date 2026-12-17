<script lang="ts">
    import { untrack } from "svelte";
    import KondisiBadge from "@/components/KondisiBadge.svelte";
    import { Alert, AlertDescription } from "@/components/ui/alert";
    import { Button } from "@/components/ui/button";
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogHeader,
        DialogTitle,
    } from "@/components/ui/dialog";
    import { Spinner } from "@/components/ui/spinner";
    import { riwayat } from "@/routes/log/kondisi_perangkat";

    type Peristiwa = {
        id: number;
        tanggal_perubahan: string;
        dari: string | null;
        ke: string;
        lokasi: string;
        lokasi_nama: string | null;
        oleh: string | null;
        catatan: string | null;
    };
    type Timeline = {
        barang: {
            id: number;
            nama: string;
            kode: string;
            serial: string | null;
            kategori_nama: string | null;
            kondisi_nama: string;
            dihapus: boolean;
        };
        riwayat: Peristiwa[];
    };

    let {
        open = $bindable(false),
        barang,
    }: {
        open?: boolean;
        barang: { id: number; nama: string; kode: string } | null;
    } = $props();

    let data = $state<Timeline | null>(null);
    let loading = $state(false);
    let loadError = $state<string | null>(null);
    let loadToken = 0;

    const dateTimeFormat = new Intl.DateTimeFormat("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });

    // "2026-12-17 14:30:00" (app timezone, no offset) -> readable local text.
    function fmtDateTime(value: string) {
        const [date, time = "00:00:00"] = value.split(" ");
        const [y, m, d] = date.split("-").map(Number);
        const [hh, mm] = time.split(":").map(Number);

        return dateTimeFormat.format(new Date(y, m - 1, d, hh, mm));
    }

    // Every time the dialog opens, load the full timeline of this device.
    $effect(() => {
        if (open && barang) {
            const id = barang.id;

            untrack(() => {
                void muat(id);
            });
        }
    });

    async function muat(id: number) {
        const token = ++loadToken;

        data = null;
        loadError = null;
        loading = true;

        try {
            const res = await fetch(riwayat(id).url, {
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
                credentials: "same-origin",
            });
            const body = await res.json().catch(() => null);

            if (token !== loadToken) {
                return;
            }

            if (!res.ok || !body) {
                loadError =
                    body?.message ?? "Riwayat kondisi tidak dapat dimuat.";

                return;
            }

            data = body as Timeline;
        } catch {
            if (token === loadToken) {
                loadError =
                    "Riwayat kondisi tidak dapat dimuat. Periksa koneksi lalu coba lagi.";
            }
        } finally {
            if (token === loadToken) {
                loading = false;
            }
        }
    }
</script>

<Dialog bind:open>
    <DialogContent
        class="max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)] sm:max-w-lg"
    >
        <DialogHeader>
            <DialogTitle>Riwayat Kondisi</DialogTitle>
            <DialogDescription>
                {#if barang}
                    {barang.nama} ·
                    <span class="font-mono break-all">{barang.kode}</span>
                {:else}
                    Riwayat perubahan kondisi perangkat.
                {/if}
            </DialogDescription>
        </DialogHeader>

        <div class="flex min-h-0 flex-col gap-4">
            <div class="-m-1 min-h-0 flex-1 space-y-4 overflow-y-auto p-1">
                {#if loading}
                    <div
                        class="flex items-center justify-center gap-2 py-10 text-sm text-muted-foreground"
                    >
                        <Spinner class="size-4" />
                        Memuat riwayat…
                    </div>
                {:else if loadError}
                    <Alert variant="destructive">
                        <AlertDescription class="text-destructive">
                            {loadError}
                        </AlertDescription>
                    </Alert>
                {:else if data}
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <span class="text-muted-foreground">
                            Kondisi saat ini
                        </span>
                        <KondisiBadge nama={data.barang.kondisi_nama} />
                        {#if data.barang.dihapus}
                            <span
                                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap text-muted-foreground"
                            >
                                Dihapus
                            </span>
                        {/if}
                    </div>

                    {#if data.riwayat.length === 0}
                        <p class="py-6 text-center text-sm text-muted-foreground">
                            Belum ada riwayat kondisi.
                        </p>
                    {:else}
                        <ol class="relative ms-1.5 space-y-5 border-s ps-5">
                            {#each data.riwayat as r, i (r.id)}
                                <li class="relative">
                                    <span
                                        class="absolute top-1.5 -start-[1.6rem] size-2.5 rounded-full border-2 border-background {i ===
                                        0
                                            ? 'bg-primary'
                                            : 'bg-muted-foreground/40'}"
                                    ></span>
                                    <div class="text-xs text-muted-foreground">
                                        {fmtDateTime(r.tanggal_perubahan)}
                                    </div>
                                    <div
                                        class="mt-1 flex flex-wrap items-center gap-1.5"
                                    >
                                        {#if r.dari === null}
                                            <span
                                                class="text-xs text-muted-foreground"
                                            >
                                                Perangkat baru
                                            </span>
                                        {:else}
                                            <KondisiBadge nama={r.dari} />
                                            <span
                                                class="text-xs text-muted-foreground"
                                                aria-hidden="true"
                                            >
                                                →
                                            </span>
                                        {/if}
                                        <KondisiBadge nama={r.ke} />
                                    </div>
                                    <div
                                        class="mt-1 text-xs text-muted-foreground [overflow-wrap:anywhere]"
                                    >
                                        <span title={r.lokasi_nama ?? r.lokasi}>
                                            {r.lokasi}
                                        </span>
                                        {#if r.oleh}
                                            · oleh {r.oleh}
                                        {/if}
                                    </div>
                                    {#if r.catatan}
                                        <p
                                            class="mt-1.5 text-sm whitespace-pre-line [overflow-wrap:anywhere]"
                                        >
                                            {r.catatan}
                                        </p>
                                    {/if}
                                </li>
                            {/each}
                        </ol>
                    {/if}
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
    </DialogContent>
</Dialog>
