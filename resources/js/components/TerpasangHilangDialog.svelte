<script lang="ts">
    import { Form } from "@inertiajs/svelte";
    import { untrack } from "svelte";
    import HilangController from "@/actions/App/Http/Controllers/Distribusi/HilangController";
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
    import { Textarea } from "@/components/ui/textarea";

    type Orang = {
        id: number;
        nama: string;
        nip: string | null;
        jabatan: string | null;
    };
    type HilangData = {
        stay_id: number;
        perangkat_daerah_id: number;
        perangkat_daerah_nama: string;
        kode_perangkat_daerah: string | null;
        kode_surat: string;
        tempat: string | null;
        perangkat: {
            nama: string;
            kategori_nama: string | null;
            kode: string | null;
            serial: string | null;
            lokasi_penempatan: string | null;
            tanggal_serah: string | null;
        };
        pic: Orang | null;
        pics: Orang[];
    };

    let {
        open = $bindable(false),
        stay,
    }: {
        open?: boolean;
        stay: {
            id: number;
            nama: string;
            kode: string;
            nomor_bast?: string;
        } | null;
    } = $props();

    /** Today as YYYY-MM-DD in the browser's local time zone. */
    function todayLocal(): string {
        const d = new Date();
        const pad = (n: number) => String(n).padStart(2, "0");

        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    }

    const dateFormat = new Intl.DateTimeFormat("id-ID", {
        dateStyle: "medium",
    });

    let data = $state<HilangData | null>(null);
    let loading = $state(false);
    let loadError = $state<string | null>(null);
    let loadToken = 0;

    let tanggal = $state(todayLocal());
    let pic = $state("");

    // Every time the dialog opens, load what the letter will be built from.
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

        try {
            const res = await fetch(HilangController.data.url(id), {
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
                    body?.message ?? "Data kehilangan tidak dapat dimuat.";

                return;
            }

            data = body as HilangData;
            tanggal = todayLocal();
            pic = "";
        } catch {
            if (token === loadToken) {
                loadError =
                    "Data kehilangan tidak dapat dimuat. Periksa koneksi lalu coba lagi.";
            }
        } finally {
            if (token === loadToken) {
                loading = false;
            }
        }
    }

    const picOptions = $derived(
        data
            ? data.pics.map((o) => ({
                  value: String(o.id),
                  label: o.nama,
                  hint: o.nip,
              }))
            : [],
    );
</script>

<Dialog bind:open>
    <DialogContent
        class="max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)] sm:max-w-2xl"
    >
        <DialogHeader>
            <DialogTitle>Laporkan Perangkat Hilang</DialogTitle>
            <DialogDescription>
                <!-- {#if stay} -->
                <!-- {#if data}
                        {data.kode_perangkat_daerah ?? "-"} ·
                        {data.perangkat.lokasi_penempatan ?? "-"}
                    {:else}
                        {stay.nama} ·
                        <span class="font-mono break-all">{stay.kode}</span>
                    {/if}
                {:else} -->
                Laporkan perangkat terpasang yang hilang.
                <!-- {/if} -->
            </DialogDescription>
        </DialogHeader>

        {#if loading}
            <div
                class="flex items-center justify-center gap-2 py-10 text-sm text-muted-foreground"
            >
                <Spinner class="size-4" />
                Memuat data…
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
            {@const d = data}
            <Form
                {...HilangController.store.form()}
                class="flex min-h-0 flex-col gap-4"
                options={{ preserveScroll: true }}
                onSuccess={() => (open = false)}
            >
                {#snippet children({ errors, processing })}
                    <!-- Only this body scrolls; the header above and the footer below stay put. -->
                    <div
                        class="-m-1 min-h-0 flex-1 space-y-4 overflow-y-auto p-1"
                    >
                        {#if errors.hilang}
                            <Alert variant="destructive">
                                <AlertDescription
                                    class="text-destructive whitespace-pre-line"
                                >
                                    {errors.hilang}
                                </AlertDescription>
                            </Alert>
                        {/if}

                        <input type="hidden" name="stay_id" value={d.stay_id} />

                        <div class="grid gap-2">
                            <span class="text-sm leading-none font-medium">
                                Lokasi dan Perangkat
                            </span>
                            <!-- Row 1: the PD (read-only) -->
                            <dl
                                class="grid gap-2.5 rounded-xl bg-muted/50 p-3 text-xs sm:grid-cols-3"
                            >
                                <div class="flex flex-col gap-1 sm:col-span-1">
                                    <dt class="text-muted-foreground">
                                        Perangkat Daerah
                                    </dt>
                                    <dd
                                        class="text-sm font-semibold break-words"
                                    >
                                        {d.kode_perangkat_daerah ?? "-"}
                                    </dd>
                                </div>
                                <div class="flex flex-col gap-1 sm:col-span-2">
                                    <dt class="text-muted-foreground">
                                        Instalasi
                                    </dt>
                                    <dd class="font-medium break-all">
                                        {d.perangkat.lokasi_penempatan ?? "-"}
                                    </dd>
                                </div>
                            </dl>
                            <!-- Row 2: the device (read-only) -->

                            <dl
                                class="grid gap-2.5 rounded-xl bg-muted/50 p-3 text-xs sm:grid-cols-3"
                            >
                                <div class="flex flex-col gap-1 sm:col-span-3">
                                    <dt class="text-muted-foreground">Nama</dt>
                                    <dd
                                        class="text-sm font-semibold break-words"
                                    >
                                        {d.perangkat.nama}
                                    </dd>
                                </div>
                                <div class="flex flex-col gap-1">
                                    <dt class="text-muted-foreground">
                                        Kategori
                                    </dt>
                                    <dd class="font-medium break-all">
                                        {d.perangkat.kategori_nama ?? "-"}
                                    </dd>
                                </div>
                                <div class="flex flex-col gap-1">
                                    <dt class="text-muted-foreground">
                                        Serial Number
                                    </dt>
                                    <dd class="font-mono font-medium break-all">
                                        {d.perangkat.serial || "-"}
                                    </dd>
                                </div>
                                <div class="flex flex-col gap-1">
                                    <dt class="text-muted-foreground">
                                        Kode Barang
                                    </dt>
                                    <dd class="font-mono font-medium break-all">
                                        {d.perangkat.kode ?? "-"}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        {#if d.pics.length > 0}
                            <div class="grid gap-2">
                                <Label for="hilang-pic">
                                    PIC (Pihak Kedua)
                                    <span class="text-destructive">*</span>
                                </Label>
                                <SearchableSelect
                                    id="hilang-pic"
                                    name="pic_id"
                                    bind:value={pic}
                                    options={picOptions}
                                    placeholder="Pilih PIC…"
                                    required
                                    hideHintOnMobile
                                />
                                <p class="text-xs text-muted-foreground">
                                    PIC pada BAST penyerahan sudah tidak aktif.
                                    Pilih PIC yang menandatangani surat.
                                </p>
                                <InputError message={errors.pic_id} />
                            </div>
                        {/if}

                        <div class="grid gap-2">
                            <Label for="hilang-tanggal">
                                Tanggal Kehilangan
                                <span class="text-destructive">*</span>
                            </Label>
                            <Input
                                id="hilang-tanggal"
                                name="tanggal_hilang"
                                type="date"
                                bind:value={tanggal}
                                max={todayLocal()}
                                required
                            />
                            {#if d.perangkat.tanggal_serah}
                                <p class="text-xs text-muted-foreground">
                                    Tidak boleh sebelum tanggal serah ({dateFormat.format(
                                        new Date(d.perangkat.tanggal_serah),
                                    )}).
                                </p>
                            {/if}
                            <InputError message={errors.tanggal_hilang} />
                        </div>

                        <div class="grid gap-2">
                            <Label for="hilang-kronologi">Kronologi</Label>
                            <Textarea
                                id="hilang-kronologi"
                                name="kronologi"
                                maxlength={1000}
                                rows={3}
                                placeholder="Opsional. Mis. perangkat tidak ditemukan sejak kantor dipindahkan"
                            />
                            <InputError message={errors.kronologi} />
                        </div>
                        <!-- 
                        <Alert>
                            <AlertDescription>
                                Draft surat kehilangan dibuat otomatis dan belum
                                bernomor. Perangkat tetap tampil di daftar ini
                                dengan kondisi Hilang dan datanya terkunci
                                sampai surat selesai atau perangkat ditandai
                                ditemukan.
                            </AlertDescription>
                        </Alert> -->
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
                                tanggal === "" ||
                                (d.pics.length > 0 && pic === "")}
                            data-test="hilang-submit-button"
                        >
                            {#if processing}<Spinner class="size-4" />{/if}
                            Laporkan Hilang
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>
