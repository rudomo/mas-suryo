<script lang="ts">
    import { router } from "@inertiajs/svelte";
    import MapPin from "@lucide/svelte/icons/map-pin";
    import { untrack } from "svelte";
    import { toast } from "svelte-sonner";
    import BastPerangkatController from "@/actions/App/Http/Controllers/Distribusi/BastPerangkatController";
    import InputError from "@/components/InputError.svelte";
    import ScanButton from "@/components/ScanButton.svelte";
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
    import { findByScan, isValidSerial } from "@/lib/kodeScan";

    type Pilihan = {
        bast_id: number;
        tipe: "penyerahan" | "penarikan";
        nomor_bast: string | null;
        perangkat_daerah_nama: string;
        ada_berkas: boolean;
        /** Penyerahan: devices in gudang with kondisi Baik. */
        barangs?: {
            id: number;
            nama: string;
            serial: string | null;
            kode: string | null;
            kategori_nama: string;
        }[];
        /** Penarikan: devices installed at this perangkat daerah that can be pulled back. */
        stays?: {
            stay_id: number;
            nama: string;
            serial: string | null;
            kode: string | null;
            kategori_nama: string;
            lokasi_penempatan: string | null;
        }[];
    };

    let {
        open = $bindable(false),
        bast,
    }: {
        open?: boolean;
        bast: {
            id: number;
            tipe: "penyerahan" | "penarikan" | "kehilangan";
            nomor_bast: string | null;
        };
    } = $props();

    let data = $state<Pilihan | null>(null);
    let loading = $state(false);
    let loadError = $state<string | null>(null);
    let loadToken = 0;

    let pilih = $state("");
    let pilihSelect = $state<ReturnType<typeof SearchableSelect> | null>(null);
    let lokasi = $state("");
    let koordinat = $state("");
    let locating = $state(false);
    let errors = $state<Record<string, string>>({});
    let processing = $state(false);

    const penarikan = $derived(bast.tipe === "penarikan");

    // Every time the dialog opens, load the devices that can be added to this BAST.
    $effect(() => {
        if (open) {
            const id = bast.id;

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
        pilih = "";
        lokasi = "";
        koordinat = "";
        locating = false;

        try {
            const res = await fetch(BastPerangkatController.data.url(id), {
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
                    body?.message ?? "Daftar perangkat tidak dapat dimuat.";

                return;
            }

            data = body as Pilihan;
        } catch {
            if (token === loadToken) {
                loadError =
                    "Daftar perangkat tidak dapat dimuat. Periksa koneksi lalu coba lagi.";
            }
        } finally {
            if (token === loadToken) {
                loading = false;
            }
        }
    }

    const options = $derived(
        penarikan
            ? (data?.stays ?? []).map((s) => ({
                  value: String(s.stay_id),
                  label: `${s.nama} — ${s.kategori_nama}`,
                  hint: s.serial ? `SN: ${s.serial}` : null,
                  keywords: s.kode,
              }))
            : (data?.barangs ?? []).map((b) => ({
                  value: String(b.id),
                  label: `${b.nama} — ${b.kategori_nama}`,
                  hint: b.serial ? `SN: ${b.serial}` : null,
                  keywords: b.kode,
              })),
    );

    /** A scanned QR: an exact kode/SN picks the device, anything else is left to the select's filter. */
    function onScan(scanned: string) {
        const exact = penarikan
            ? findByScan(data?.stays ?? [], scanned, (s) => [
                  s.kode,
                  s.serial,
              ]).map((s) => String(s.stay_id))
            : findByScan(data?.barangs ?? [], scanned, (b) => [
                  b.kode,
                  b.serial,
              ]).map((b) => String(b.id));

        if (exact.length === 1) {
            pilih = exact[0];

            return;
        }

        pilihSelect?.applySearch(scanned);
    }

    // The read-only details of the chosen device.
    const terpilih = $derived(
        penarikan
            ? ((data?.stays ?? []).find((s) => String(s.stay_id) === pilih) ??
                  null)
            : ((data?.barangs ?? []).find((b) => String(b.id) === pilih) ??
                  null),
    );

    const bisaKirim = $derived(
        pilih !== "" && (penarikan || lokasi.trim() !== ""),
    );

    /** Fills the field as "latitude, longitude"; the server stores it as "longitude,latitude". */
    function ambilLokasi() {
        if (!navigator.geolocation) {
            toast.error("Browser ini tidak mendukung GPS.");

            return;
        }

        if (!window.isSecureContext) {
            toast.error(
                "GPS hanya bisa dipakai lewat HTTPS atau localhost. Isi koordinat secara manual.",
            );

            return;
        }

        locating = true;

        navigator.geolocation.getCurrentPosition(
            (position) => {
                koordinat = `${position.coords.latitude.toFixed(6)}, ${position.coords.longitude.toFixed(6)}`;
                locating = false;
            },
            (error) => {
                locating = false;

                if (error.code === error.PERMISSION_DENIED) {
                    toast.error(
                        "Izin lokasi ditolak. Aktifkan izin lokasi di browser.",
                    );
                } else if (error.code === error.TIMEOUT) {
                    toast.error("Pengambilan lokasi terlalu lama. Coba lagi.");
                } else {
                    toast.error(
                        "Lokasi tidak tersedia. Coba lagi atau isi manual.",
                    );
                }
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 },
        );
    }

    function kirim(event: SubmitEvent) {
        event.preventDefault();

        if (!data || !bisaKirim) {
            return;
        }

        const payload = penarikan
            ? { stay_id: Number(pilih) }
            : {
                  barang_id: Number(pilih),
                  lokasi_penempatan: lokasi,
                  long_lat: koordinat.trim() === "" ? null : koordinat,
              };

        router.post(BastPerangkatController.store.url(bast.id), payload, {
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
        });
    }
</script>

<Dialog bind:open>
    <DialogContent
        class="max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)] sm:max-w-2xl"
    >
        <DialogHeader>
            <DialogTitle>
                {penarikan ? "Penarikan Perangkat" : "Pemasangan Perangkat"}
            </DialogTitle>
            <DialogDescription>
                Tambahkan perangkat ke
                <span class="font-mono font-medium break-all">
                    {bast.nomor_bast ?? "-"}
                </span>
            </DialogDescription>
        </DialogHeader>

        {#if loading}
            <div
                class="flex items-center justify-center gap-2 py-10 text-sm text-muted-foreground"
            >
                <Spinner class="size-4" />
                Memuat daftar perangkat…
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
                    {#if errors.tambah_perangkat}
                        <Alert variant="destructive">
                            <AlertDescription
                                class="text-destructive whitespace-pre-line"
                            >
                                {errors.tambah_perangkat}
                            </AlertDescription>
                        </Alert>
                    {/if}

                    {#if data.ada_berkas}
                        <div
                            class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-700 dark:border-amber-800/70 dark:bg-amber-950/60 dark:text-amber-300"
                        >
                            BAST ini sudah memiliki dokumen. Menambah perangkat
                            menghapus dokumen yang sudah diunggah karena daftar
                            perangkatnya berubah; unggah ulang dokumen yang
                            sesuai setelahnya.
                        </div>
                    {/if}

                    <!-- Row 1: the device and its read-only details -->
                    <div class="grid gap-3">
                        <div class="grid gap-2">
                            <Label for="tambah-perangkat">
                                Perangkat
                                <span class="text-destructive">*</span>
                            </Label>
                            <SearchableSelect
                                bind:this={pilihSelect}
                                id="tambah-perangkat"
                                bind:value={pilih}
                                {options}
                                placeholder="Cari nama perangkat, SN, atau kode…"
                                emptyText={penarikan
                                    ? "Tidak ada perangkat yang dapat ditarik."
                                    : "Tidak ada perangkat yang tersedia."}
                                required
                                hideHintOnMobile
                            >
                                {#snippet actions()}
                                    <ScanButton
                                        onscan={onScan}
                                        title="Pindai QR Perangkat"
                                        validate={isValidSerial}
                                        rejectedText="QR terdeteksi, tetapi isinya tidak dapat dipakai untuk mencari."
                                        class="size-7 rounded-lg border-transparent bg-transparent text-muted-foreground shadow-none active:not-aria-[haspopup]:translate-y-0 dark:border-transparent dark:bg-transparent"
                                    />
                                {/snippet}
                            </SearchableSelect>
                            <InputError
                                message={errors.barang_id ?? errors.stay_id}
                            />
                        </div>

                        <dl
                            class="grid gap-2.5 rounded-xl bg-muted/50 p-3 text-xs sm:grid-cols-3"
                        >
                            <div class="flex flex-col gap-1">
                                <dt class="text-muted-foreground">Kategori</dt>
                                <dd class="font-medium break-all">
                                    {terpilih?.kategori_nama ?? "-"}
                                </dd>
                            </div>
                            <div class="flex flex-col gap-1">
                                <dt class="text-muted-foreground">
                                    Serial Number
                                </dt>
                                <dd class="font-mono font-medium break-all">
                                    {terpilih?.serial || "-"}
                                </dd>
                            </div>
                            <div class="flex flex-col gap-1">
                                <dt class="text-muted-foreground">
                                    Kode Barang
                                </dt>
                                <dd class="font-mono font-medium break-all">
                                    {terpilih?.kode ?? "-"}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    {#if penarikan}
                        <Alert>
                            <AlertDescription>
                                Perangkat tetap terpasang di {data.perangkat_daerah_nama}
                                dan baru kembali ke gudang saat BAST penarikan selesai.
                                Selama itu kondisinya tidak dapat diubah.
                            </AlertDescription>
                        </Alert>
                    {:else}
                        <!-- Row 2: installation place and coordinates -->
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid content-start gap-2">
                                <Label for="tambah-lokasi">
                                    Lokasi Instalasi
                                    <span class="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="tambah-lokasi"
                                    bind:value={lokasi}
                                    maxlength={200}
                                    placeholder="Mis. Ruang Server Lt. 2, Rak Utama"
                                    autocomplete="off"
                                    required
                                />
                                <InputError
                                    message={errors.lokasi_penempatan}
                                />
                            </div>

                            <div class="grid content-start gap-2">
                                <Label for="tambah-koordinat">Koordinat</Label>
                                <div class="flex items-center gap-2">
                                    <Input
                                        id="tambah-koordinat"
                                        bind:value={koordinat}
                                        maxlength={50}
                                        placeholder="-7.868512, 111.462014"
                                        autocomplete="off"
                                        class="flex-1"
                                    />
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon"
                                        class="size-10 shrink-0 rounded-xl"
                                        aria-label="Ambil lokasi saat ini"
                                        title="Ambil lokasi saat ini"
                                        disabled={locating}
                                        onclick={ambilLokasi}
                                    >
                                        <MapPin
                                            class={locating
                                                ? "size-4 animate-pulse"
                                                : "size-4"}
                                        />
                                    </Button>
                                </div>
                                <InputError message={errors.long_lat} />
                            </div>
                        </div>
                    {/if}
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
                        disabled={processing || !bisaKirim}
                        data-test="bast-tambah-perangkat-submit-button"
                    >
                        {#if processing}<Spinner class="size-4" />{/if}
                        Tambah Perangkat
                    </Button>
                </DialogFooter>
            </form>
        {/if}
    </DialogContent>
</Dialog>
