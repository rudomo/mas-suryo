<script lang="ts">
    import { router } from "@inertiajs/svelte";
    import { untrack } from "svelte";
    import PenarikanController from "@/actions/App/Http/Controllers/Distribusi/PenarikanController";
    import PerangkatTerpasangController from "@/actions/App/Http/Controllers/Distribusi/PerangkatTerpasangController";
    import InputError from "@/components/InputError.svelte";
    import SearchableSelect from "@/components/SearchableSelect.svelte";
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
    import { Input } from "@/components/ui/input";
    import { Label } from "@/components/ui/label";
    import { Spinner } from "@/components/ui/spinner";
    import { can } from "@/lib/can";
    import { index as picInviteIndex } from "@/routes/perangkat_daerah/pic_invite";

    type TarikData = {
        stay_id: number;
        perangkat: {
            nama: string;
            kode: string | null;
            serial: string | null;
            kategori_nama: string | null;
        };
        perangkat_daerah_id: number;
        perangkat_daerah_nama: string;
        punya_pic: boolean;
        // Draft penarikan BASTs of this perangkat daerah the device can be added to.
        drafts: {
            id: number;
            nomor_bast: string;
            tanggal: string | null;
            jumlah: number;
        }[];
    };

    let {
        open = $bindable(false),
        stay,
    }: {
        open?: boolean;
        stay: { id: number; nama: string; kode: string } | null;
    } = $props();

    /** Value of the BAST select that means "create a new BAST". */
    const BARU = "baru";

    const dateFormat = new Intl.DateTimeFormat("id-ID", {
        dateStyle: "medium",
    });

    let data = $state<TarikData | null>(null);
    let loading = $state(false);
    let loadError = $state<string | null>(null);
    let loadToken = 0;

    let bast = $state(BARU);
    let errors = $state<Record<string, string>>({});
    let processing = $state(false);

    // Every time the dialog opens, load this device's perangkat daerah and its draft penarikan BASTs.
    $effect(() => {
        if (open && stay) {
            const id = stay.id;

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
        errors = {};
        processing = false;
        bast = BARU;

        try {
            const res = await fetch(
                PerangkatTerpasangController.tarikData.url(id),
                {
                    headers: {
                        Accept: "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                    },
                    credentials: "same-origin",
                },
            );
            const body = await res.json().catch(() => null);

            if (token !== loadToken) {
                return;
            }

            if (!res.ok || !body) {
                loadError =
                    body?.message ?? "Data penarikan tidak dapat dimuat.";

                return;
            }

            data = body as TarikData;
        } catch {
            if (token === loadToken) {
                loadError =
                    "Data penarikan tidak dapat dimuat. Periksa koneksi lalu coba lagi.";
            }
        } finally {
            if (token === loadToken) {
                loading = false;
            }
        }
    }

    const bastOptions = $derived([
        { value: BARU, label: "Buat BAST baru", hint: null as string | null },
        ...(data?.drafts ?? []).map((d) => ({
            value: String(d.id),
            label: d.nomor_bast,
            hint: `${d.jumlah} perangkat${d.tanggal ? ` · ${dateFormat.format(new Date(d.tanggal))}` : ""}`,
        })),
    ]);

    function kirim(event: SubmitEvent) {
        event.preventDefault();

        if (!data) {
            return;
        }

        router.post(
            PenarikanController.store.url(),
            {
                stay_id: data.stay_id,
                bast_id: bast === BARU ? null : Number(bast),
            },
            {
                preserveScroll: true,
                onStart: () => {
                    processing = true;
                    errors = {};
                },
                onSuccess: () => {
                    open = false;
                },
                onError: (galat) => {
                    errors = galat as Record<string, string>;
                },
                onFinish: () => {
                    processing = false;
                },
            },
        );
    }

    function keUndanganPic() {
        open = false;
        router.visit(picInviteIndex().url);
    }
</script>

<Dialog bind:open>
    <DialogContent
        class="max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)] sm:max-w-2xl"
    >
        <DialogHeader>
            <DialogTitle>Penarikan Perangkat</DialogTitle>
            <DialogDescription>
                Tarik alat dari Perangkat Daerah ke gudang Kominfo
            </DialogDescription>
        </DialogHeader>

        {#if loading}
            <div
                class="flex items-center justify-center gap-2 py-10 text-sm text-muted-foreground"
            >
                <Spinner class="size-4" />
                Memuat data penarikan…
            </div>
        {:else if loadError}
            <div class="space-y-4">
                <Alert variant="destructive">
                    <AlertDescription class="text-destructive">
                        {loadError}
                    </AlertDescription>
                </Alert>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        onclick={() => (open = false)}
                    >
                        Tutup
                    </Button>
                </DialogFooter>
            </div>
        {:else if data}
            <form class="flex min-h-0 flex-col gap-4" onsubmit={kirim}>
                <!-- Only this body scrolls; the header above and the footer below stay put. -->
                <div class="-m-1 min-h-0 flex-1 space-y-4 overflow-y-auto p-1">
                    {#if errors.tarik}
                        <Alert variant="destructive">
                            <AlertDescription
                                class="text-destructive whitespace-pre-line"
                            >
                                {errors.tarik}
                            </AlertDescription>
                        </Alert>
                    {/if}

                    <InputError message={errors.stay_id} />

                    <!-- Row 1: the device (read-only) -->
                    <div class="grid gap-2">
                        <span class="text-sm leading-none font-medium">
                            Perangkat
                        </span>
                        <dl
                            class="grid gap-2.5 rounded-xl bg-muted/50 p-3 text-xs sm:grid-cols-3"
                        >
                            <div class="flex flex-col gap-1 sm:col-span-3">
                                <dt class="text-muted-foreground">Nama</dt>
                                <dd class="text-sm font-semibold break-words">
                                    {data.perangkat.nama}
                                </dd>
                            </div>
                            <div class="flex flex-col gap-1">
                                <dt class="text-muted-foreground">Kategori</dt>
                                <dd class="font-medium break-all">
                                    {data.perangkat.kategori_nama ?? "-"}
                                </dd>
                            </div>
                            <div class="flex flex-col gap-1">
                                <dt class="text-muted-foreground">
                                    Serial Number
                                </dt>
                                <dd class="font-mono font-medium break-all">
                                    {data.perangkat.serial || "-"}
                                </dd>
                            </div>
                            <div class="flex flex-col gap-1">
                                <dt class="text-muted-foreground">
                                    Kode Barang
                                </dt>
                                <dd class="font-mono font-medium break-all">
                                    {data.perangkat.kode ?? "-"}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Row 2: its perangkat daerah (read-only) and the BAST to add it to -->
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid content-start gap-2">
                            <Label for="tarik-pd">Perangkat Daerah</Label>
                            <Input
                                id="tarik-pd"
                                value={data.perangkat_daerah_nama}
                                readonly
                                title={data.perangkat_daerah_nama}
                            />
                        </div>

                        <fieldset
                            disabled={!data.punya_pic}
                            class="grid min-w-0 content-start gap-2"
                        >
                            <Label for="tarik-bast">BAST</Label>
                            <SearchableSelect
                                id="tarik-bast"
                                bind:value={bast}
                                options={bastOptions}
                                placeholder="Pilih BAST…"
                                hideHintOnMobile
                            />
                            <p class="text-xs text-muted-foreground">
                                {#if bast === BARU}
                                    PIC mengikuti BAST penyerahan alat ini.
                                {:else}
                                    Data mengikuti BAST yang dipilih.
                                {/if}
                            </p>
                            <InputError message={errors.bast_id} />
                        </fieldset>
                    </div>

                    {#if !data.punya_pic}
                        <Alert>
                            <AlertDescription>
                                Perangkat Daerah ini belum memiliki PIC. Undang
                                PIC untuk Perangkat Daerah ini terlebih dahulu.
                            </AlertDescription>
                        </Alert>
                    {:else}
                        <Alert>
                            <AlertDescription>
                                Perangkat tetap terpasang di perangkat daerah
                                dan baru kembali ke gudang saat BAST penarikan
                                selesai. Selama itu kondisinya tidak dapat
                                diubah.
                            </AlertDescription>
                        </Alert>
                    {/if}
                </div>

                <DialogFooter class="shrink-0">
                    {#if !data.punya_pic}
                        <Button
                            type="button"
                            variant="outline"
                            onclick={() => (open = false)}
                        >
                            Tutup
                        </Button>
                        {#if can("pic.invite")}
                            <Button type="button" onclick={keUndanganPic}>
                                + PIC
                            </Button>
                        {/if}
                    {:else}
                        <Button
                            type="button"
                            variant="outline"
                            onclick={() => (open = false)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            disabled={processing}
                            data-test="tarik-submit-button"
                        >
                            {#if processing}<Spinner class="size-4" />{/if}
                            Simpan Penarikan
                        </Button>
                    {/if}
                </DialogFooter>
            </form>
        {/if}
    </DialogContent>
</Dialog>
