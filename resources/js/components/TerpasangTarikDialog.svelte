<script lang="ts">
    import { router } from "@inertiajs/svelte";
    import { untrack } from "svelte";
    import PenarikanController from "@/actions/App/Http/Controllers/Distribusi/PenarikanController";
    import PerangkatTerpasangController from "@/actions/App/Http/Controllers/Distribusi/PerangkatTerpasangController";
    import InputError from "@/components/InputError.svelte";
    import MultiSelect from "@/components/MultiSelect.svelte";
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
    import { Textarea } from "@/components/ui/textarea";

    type Perangkat = {
        stay_id: number;
        nama: string;
        kode: string | null;
        serial: string | null;
        nomor_bast: string;
    };
    type Orang = {
        id: number;
        nama: string;
        nip: string | null;
        jabatan: string | null;
    };
    type TarikData = {
        stay_id: number;
        perangkat_daerah_id: number;
        perangkat_daerah_nama: string;
        pic_id: number | null;
        pics: Orang[];
        perangkat: Perangkat[];
    };

    let {
        open = $bindable(false),
        stay,
    }: {
        open?: boolean;
        stay: { id: number; nama: string; kode: string } | null;
    } = $props();

    /** Today as YYYY-MM-DD in the browser's local time zone. */
    function todayLocal(): string {
        const d = new Date();
        const pad = (n: number) => String(n).padStart(2, "0");

        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    }

    let data = $state<TarikData | null>(null);
    let loading = $state(false);
    let loadError = $state<string | null>(null);
    let loadToken = 0;

    let stayIds = $state<string[]>([]);
    let pic = $state("");
    let tanggal = $state(todayLocal());
    let tempat = $state("");
    let catatan = $state("");
    let errors = $state<Record<string, string>>({});
    let processing = $state(false);

    // Every time the dialog opens, load what can be pulled back from this device's perangkat daerah.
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

            const hasil = body as TarikData;

            data = hasil;
            stayIds = [String(id)];
            pic = String(hasil.pic_id ?? "");
            tanggal = todayLocal();
            tempat = "";
            catatan = "";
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

    const perangkatOptions = $derived(
        data
            ? data.perangkat.map((p) => ({
                  value: String(p.stay_id),
                  label: p.nama,
                  hint: p.kode,
                  keywords: [p.serial, p.nomor_bast].filter(Boolean).join(" "),
                  chipLabel: p.nama,
                  chipHint: p.kode,
              }))
            : [],
    );

    const picOptions = $derived(
        data
            ? data.pics.map((o) => ({ value: String(o.id), label: o.nama }))
            : [],
    );

    const itemsError = $derived(
        errors.items ??
            Object.entries(errors).find(([key]) =>
                key.startsWith("items."),
            )?.[1],
    );

    function kirim(event: SubmitEvent) {
        event.preventDefault();

        if (!data || stayIds.length === 0) {
            errors = { items: "Pilih minimal satu perangkat." };

            return;
        }

        // No kondisi is sent: the server uses each device's current kondisi as the kondisi kembali.
        router.post(
            PenarikanController.store.url(),
            {
                perangkat_daerah_id: data.perangkat_daerah_id,
                pic_id: Number(pic),
                tanggal,
                tempat,
                catatan,
                items: stayIds.map((id) => ({ stay_id: Number(id) })),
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
</script>

<Dialog bind:open>
    <DialogContent
        class="max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)] sm:max-w-xl"
    >
        <DialogHeader>
            <DialogTitle>Penarikan Perangkat &amp; BAST</DialogTitle>
            <DialogDescription>
                {#if data}
                    Tarik perangkat dari {data.perangkat_daerah_nama} ke gudang.
                    Draft BAST penarikan dibuat otomatis.
                {:else}
                    Tarik perangkat dari perangkat daerah ke gudang.
                {/if}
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

                    {#if data.pics.length === 0}
                        <Alert>
                            <AlertDescription>
                                Perangkat daerah ini belum punya PIC aktif. Buat
                                undangan PIC terlebih dahulu.
                            </AlertDescription>
                        </Alert>
                    {/if}

                    <div class="grid gap-2">
                        <Label for="tarik-perangkat">
                            Daftar Perangkat
                            <span class="text-destructive">*</span>
                        </Label>
                        <MultiSelect
                            id="tarik-perangkat"
                            bind:value={stayIds}
                            options={perangkatOptions}
                            placeholder="Cari nama perangkat, SN, atau kode…"
                            emptyText="Tidak ada perangkat yang dapat ditarik."
                            hideHintOnMobile
                        />
                        <!-- <p class="text-xs text-muted-foreground">
                            Hanya perangkat pada BAST penyerahan yang sudah
                            selesai.
                        </p> -->
                        <InputError message={itemsError} />
                    </div>

                    <Alert>
                        <AlertDescription>
                            Jika ada perubahan kondisi alat saat penarikan, ubah
                            dulu kondisi dengan menu "Ubah Kondisi".
                        </AlertDescription>
                    </Alert>

                    <div class="grid gap-2">
                        <Label for="tarik-pic">
                            PIC Perangkat Daerah
                            <span class="text-destructive">*</span>
                        </Label>
                        <SearchableSelect
                            id="tarik-pic"
                            name="pic_id"
                            bind:value={pic}
                            options={picOptions}
                            placeholder="Pilih PIC…"
                            emptyText="Perangkat daerah ini belum punya PIC aktif."
                            required
                            hideHintOnMobile
                        />
                        <InputError message={errors.pic_id} />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid content-start gap-2">
                            <Label for="tarik-tanggal">
                                Tanggal Penarikan
                                <span class="text-destructive">*</span>
                            </Label>
                            <Input
                                id="tarik-tanggal"
                                type="date"
                                bind:value={tanggal}
                                required
                            />
                            <InputError message={errors.tanggal} />
                        </div>

                        <div class="grid content-start gap-2">
                            <Label for="tarik-tempat">
                                Tempat ttd BAST
                                <span class="text-destructive">*</span>
                            </Label>
                            <Input
                                id="tarik-tempat"
                                bind:value={tempat}
                                maxlength={200}
                                placeholder="Mis. Ponorogo"
                                autocomplete="off"
                                required
                            />
                            <InputError message={errors.tempat} />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="tarik-catatan">Catatan</Label>
                        <Textarea
                            id="tarik-catatan"
                            bind:value={catatan}
                            maxlength={1000}
                            rows={3}
                        />
                        <InputError message={errors.catatan} />
                    </div>
                </div>

                <DialogFooter class="shrink-0">
                    <Button
                        type="button"
                        variant="outline"
                        onclick={() => (open = false)}
                    >
                        Batal
                    </Button>
                    <Button
                        type="submit"
                        disabled={processing ||
                            stayIds.length === 0 ||
                            data.pics.length === 0}
                        data-test="tarik-submit-button"
                    >
                        {#if processing}<Spinner class="size-4" />{/if}
                        Simpan Penarikan
                    </Button>
                </DialogFooter>
            </form>
        {/if}
    </DialogContent>
</Dialog>
