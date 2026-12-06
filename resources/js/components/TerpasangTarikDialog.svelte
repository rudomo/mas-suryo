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
        kondisi_id: number;
        kondisi_nama: string | null;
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
    type KondisiOption = { id: number; kondisi: string };

    let {
        open = $bindable(false),
        stay,
        kondisiOptions,
    }: {
        open?: boolean;
        stay: { id: number; nama: string; kode: string } | null;
        kondisiOptions: KondisiOption[];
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
    let kondisiPer = $state<Record<string, string>>({});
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
            // Every device starts with its current kondisi as the kondisi kembali.
            kondisiPer = Object.fromEntries(
                hasil.perangkat.map((p) => [
                    String(p.stay_id),
                    String(p.kondisi_id),
                ]),
            );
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

    // Hilang belongs to the missing-device flow (a later stage), so it is not offered here.
    const kondisiOpts = $derived(
        kondisiOptions.filter((k) => k.kondisi !== "Hilang"),
    );

    const dipilih = $derived(
        data
            ? stayIds
                  .map((id) =>
                      data!.perangkat.find((p) => String(p.stay_id) === id),
                  )
                  .filter((p): p is Perangkat => p !== undefined)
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

        router.post(
            PenarikanController.store.url(),
            {
                perangkat_daerah_id: data.perangkat_daerah_id,
                pic_id: Number(pic),
                tanggal,
                tempat,
                catatan,
                items: stayIds.map((id) => ({
                    stay_id: Number(id),
                    kondisi_id: Number(kondisiPer[id]),
                })),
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
        class="max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)] sm:max-w-2xl"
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

                    <div
                        class="grid gap-2 border-b border-slate-200 pb-4 dark:border-slate-800"
                    >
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
                        <p class="text-xs text-muted-foreground">
                            Hanya perangkat pada BAST penyerahan yang sudah
                            selesai.
                        </p>
                        <InputError message={itemsError} />
                    </div>

                    {#if dipilih.length > 0}
                        <div class="grid gap-2">
                            <span class="text-sm font-medium">
                                Kondisi saat dikembalikan
                            </span>
                            <ul class="grid gap-2">
                                {#each dipilih as p (p.stay_id)}
                                    <li
                                        class="flex flex-col gap-2 rounded-xl border p-3 sm:flex-row sm:items-center sm:justify-between"
                                    >
                                        <div class="min-w-0">
                                            <p
                                                class="text-sm leading-snug font-medium"
                                            >
                                                {p.nama}
                                            </p>
                                            <p
                                                class="font-mono text-xs break-all text-muted-foreground"
                                            >
                                                {p.kode ?? "-"} · BAST
                                                {p.nomor_bast}
                                            </p>
                                        </div>
                                        <div class="shrink-0 sm:w-44">
                                            <label
                                                class="sr-only"
                                                for="tarik-kondisi-{p.stay_id}"
                                            >
                                                Kondisi kembali {p.nama}
                                            </label>
                                            <select
                                                id="tarik-kondisi-{p.stay_id}"
                                                class="h-9 w-full rounded-lg border border-input bg-transparent px-2.5 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                                                bind:value={
                                                    kondisiPer[
                                                        String(p.stay_id)
                                                    ]
                                                }
                                            >
                                                {#each kondisiOpts as k (k.id)}
                                                    <option
                                                        value={String(k.id)}
                                                    >
                                                        {k.kondisi}
                                                    </option>
                                                {/each}
                                            </select>
                                        </div>
                                    </li>
                                {/each}
                            </ul>
                            <p class="text-xs text-muted-foreground">
                                Perangkat kembali ke gudang dengan kondisi ini.
                                Bila berbeda dari kondisi sekarang, perubahannya
                                tercatat di riwayat kondisi perangkat.
                            </p>
                        </div>
                    {/if}

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid content-start gap-2">
                            <span class="text-sm font-medium">
                                Perangkat Daerah
                            </span>
                            <p class="text-sm break-words">
                                {data.perangkat_daerah_nama}
                            </p>
                        </div>

                        <div class="grid content-start gap-2">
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
                        <p class="text-xs text-muted-foreground">
                            Catatan untuk BAST penarikan ini.
                        </p>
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
