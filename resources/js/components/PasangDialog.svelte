<script module lang="ts">
    export type PasangOptions = {
        barangs: {
            id: number;
            nama: string;
            serial: string | null;
            kode: string;
            kategori_nama: string;
        }[];
        perangkatDaerahs: {
            id: number;
            nama: string;
            kode: string | null;
            punya_pic: boolean;
            // Draft penyerahan BASTs of this perangkat daerah the device can be added to.
            drafts: {
                id: number;
                nomor_bast: string;
                tanggal: string | null;
                jumlah: number;
            }[];
        }[];
    };
</script>

<script lang="ts">
    import { Form, router } from "@inertiajs/svelte";
    import MapPin from "@lucide/svelte/icons/map-pin";
    import { toast } from "svelte-sonner";
    import PerangkatTerpasangController from "@/actions/App/Http/Controllers/Distribusi/PerangkatTerpasangController";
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
    import { can } from "@/lib/can";
    import { findByScan, isValidSerial } from "@/lib/kodeScan";
    import { index as picInviteIndex } from "@/routes/perangkat_daerah/pic_invite";

    let {
        open = $bindable(false),
        options,
        initialBarangId = null,
        lockBarang = false,
    }: {
        open?: boolean;
        options: PasangOptions;
        initialBarangId?: number | null;
        /** Show the preselected device as read-only instead of a picker. */
        lockBarang?: boolean;
    } = $props();

    /** Value of the BAST select that means "create a new BAST". */
    const BARU = "baru";

    let barang = $state("");
    let pd = $state("");
    let bast = $state(BARU);
    let barangSelect = $state<ReturnType<typeof SearchableSelect> | null>(null);
    let koordinat = $state("");
    let locating = $state(false);

    // Each time the dialog opens, start from scratch (optionally with one device preselected).
    $effect(() => {
        if (open) {
            barang = initialBarangId !== null ? String(initialBarangId) : "";
            pd = "";
            bast = BARU;
            koordinat = "";
            locating = false;
        }
    });

    const dateFormat = new Intl.DateTimeFormat("id-ID", {
        dateStyle: "medium",
    });

    const barangOptions = $derived(
        options.barangs.map((b) => ({
            value: String(b.id),
            label: `${b.nama} — ${b.kategori_nama}`,
            hint: b.serial ? `SN: ${b.serial}` : null,
            keywords: b.kode,
        })),
    );

    const pdOptions = $derived(
        options.perangkatDaerahs.map((p) => ({
            value: String(p.id),
            label: p.nama,
            hint: p.kode,
        })),
    );

    const selectedBarang = $derived(
        options.barangs.find((b) => String(b.id) === barang) ?? null,
    );
    const selectedPd = $derived(
        options.perangkatDaerahs.find((p) => String(p.id) === pd) ?? null,
    );
    // The chosen perangkat daerah has no active PIC: nothing else can be filled in.
    const tanpaPic = $derived(selectedPd !== null && !selectedPd.punya_pic);

    const bastOptions = $derived([
        { value: BARU, label: "Buat BAST baru", hint: null as string | null },
        ...(selectedPd?.drafts ?? []).map((d) => ({
            value: String(d.id),
            label: d.nomor_bast,
            hint: `${d.jumlah} perangkat${d.tanggal ? ` · ${dateFormat.format(new Date(d.tanggal))}` : ""}`,
        })),
    ]);

    /** A scanned QR: an exact kode/SN picks the device, anything else is left to the select's filter. */
    function onScanBarang(scanned: string) {
        const exact = findByScan(options.barangs, scanned, (b) => [
            b.kode,
            b.serial,
        ]);

        if (exact.length === 1) {
            barang = String(exact[0].id);

            return;
        }

        barangSelect?.applySearch(scanned);
    }

    // A different perangkat daerah has different drafts: go back to a new BAST.
    function onPdChange() {
        bast = BARU;
    }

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
            <DialogTitle>Pemasangan Perangkat</DialogTitle>
            <DialogDescription>
                Pasang alat dari gudang Kominfo ke Perangkat Daerah
            </DialogDescription>
        </DialogHeader>

        <Form
            {...PerangkatTerpasangController.store.form()}
            class="flex min-h-0 flex-col gap-4"
            options={{ preserveScroll: true }}
            onSuccess={() => (open = false)}
        >
            {#snippet children({ errors, processing })}
                <!-- Only this body scrolls; the header above and the footer below stay put. -->
                <div class="-m-1 min-h-0 flex-1 space-y-4 overflow-y-auto p-1">
                    {#if errors.pasang}
                        <Alert variant="destructive">
                            <AlertDescription
                                class="text-destructive whitespace-pre-line"
                            >
                                {errors.pasang}
                            </AlertDescription>
                        </Alert>
                    {/if}

                    <!-- Row 1: device and its read-only details -->
                    <fieldset
                        disabled={tanpaPic}
                        class="grid min-w-0 gap-3 border-b border-slate-200 pb-4 dark:border-slate-800"
                    >
                        <div class="grid gap-2">
                            <Label for="pasang-barang">
                                Perangkat
                                <span class="text-destructive">*</span>
                            </Label>
                            {#if lockBarang}
                                <input
                                    type="hidden"
                                    name="barang_id"
                                    value={barang}
                                />
                                <Input
                                    id="pasang-barang"
                                    value={selectedBarang
                                        ? `${selectedBarang.nama} — ${selectedBarang.kategori_nama}`
                                        : ""}
                                    readonly
                                    class="bg-muted/50"
                                />
                            {:else}
                                <SearchableSelect
                                    bind:this={barangSelect}
                                    id="pasang-barang"
                                    name="barang_id"
                                    bind:value={barang}
                                    options={barangOptions}
                                    placeholder="Cari nama perangkat, SN, atau kode…"
                                    emptyText="Tidak ada perangkat yang tersedia."
                                    required
                                    hideHintOnMobile
                                    class="min-w-0"
                                >
                                    {#snippet actions()}
                                        <ScanButton
                                            onscan={onScanBarang}
                                            title="Pindai QR Perangkat"
                                            validate={isValidSerial}
                                            rejectedText="QR terdeteksi, tetapi isinya tidak dapat dipakai untuk mencari."
                                            class="size-7 rounded-lg border-transparent bg-transparent text-muted-foreground shadow-none active:not-aria-[haspopup]:translate-y-0 dark:border-transparent dark:bg-transparent"
                                        />
                                    {/snippet}
                                </SearchableSelect>
                            {/if}
                            <InputError message={errors.barang_id} />
                        </div>

                        <dl
                            class="grid gap-2.5 rounded-xl bg-muted/50 p-3 text-xs sm:grid-cols-3"
                        >
                            <div class="flex flex-col gap-1">
                                <dt class="text-muted-foreground">Kategori</dt>
                                <dd class="font-medium break-all">
                                    {selectedBarang?.kategori_nama ?? "-"}
                                </dd>
                            </div>
                            <div class="flex flex-col gap-1">
                                <dt class="text-muted-foreground">
                                    Serial Number
                                </dt>
                                <dd class="font-mono font-medium break-all">
                                    {selectedBarang?.serial || "-"}
                                </dd>
                            </div>
                            <div class="flex flex-col gap-1">
                                <dt class="text-muted-foreground">
                                    Kode Barang
                                </dt>
                                <dd class="font-mono font-medium break-all">
                                    {selectedBarang?.kode ?? "-"}
                                </dd>
                            </div>
                        </dl>
                    </fieldset>

                    <!-- Row 2: perangkat daerah and the BAST to add the device to -->
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid content-start gap-2">
                            <Label for="pasang-pd">
                                Perangkat Daerah
                                <span class="text-destructive">*</span>
                            </Label>
                            <SearchableSelect
                                id="pasang-pd"
                                name="perangkat_daerah_id"
                                bind:value={pd}
                                options={pdOptions}
                                placeholder="Cari perangkat daerah…"
                                onchange={onPdChange}
                                required
                            />
                            <InputError message={errors.perangkat_daerah_id} />
                        </div>

                        <fieldset
                            disabled={tanpaPic || selectedPd === null}
                            class="grid min-w-0 content-start gap-2"
                        >
                            <Label for="pasang-bast">BAST</Label>
                            <input
                                type="hidden"
                                name="bast_id"
                                value={bast === BARU ? "" : bast}
                            />
                            <SearchableSelect
                                id="pasang-bast"
                                bind:value={bast}
                                options={bastOptions}
                                placeholder="Pilih BAST…"
                                hideHintOnMobile
                            />
                            <p class="text-xs text-muted-foreground">
                                {#if selectedPd === null}
                                    Pilih perangkat daerah terlebih dahulu.
                                    <!-- {:else if bast === BARU}
                                    PIC pertama perangkat daerah ini, tanggal
                                    hari ini, dan nama perangkat daerah sebagai
                                    tempat ttd diisi otomatis.
                                {:else}
                                    PIC, tanggal, dan tempat ttd mengikuti BAST
                                    yang dipilih. -->
                                {/if}
                                {#if tanpaPic}
                                    PD belum memiliki PIC. Klik +PIC untuk
                                    undang.
                                {/if}
                            </p>
                            <InputError message={errors.bast_id} />
                        </fieldset>
                    </div>

                    <!-- Row 3: installation place and coordinates -->
                    <fieldset
                        disabled={tanpaPic}
                        class="grid min-w-0 gap-4 sm:grid-cols-2"
                    >
                        <div class="grid content-start gap-2">
                            <Label for="pasang-lokasi">
                                Lokasi Instalasi
                                <span class="text-destructive">*</span>
                            </Label>
                            <Input
                                id="pasang-lokasi"
                                name="lokasi_penempatan"
                                maxlength={200}
                                placeholder="Mis. Ruang Server Lt. 2, Rak Utama"
                                autocomplete="off"
                                required
                            />
                            <InputError message={errors.lokasi_penempatan} />
                        </div>

                        <div class="grid content-start gap-2">
                            <Label for="pasang-koordinat">Koordinat</Label>
                            <div class="flex items-center gap-2">
                                <Input
                                    id="pasang-koordinat"
                                    name="long_lat"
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
                            <!-- <p class="text-xs text-muted-foreground">
                                Opsional. Format: latitude, longitude.
                            </p> -->
                            <InputError message={errors.long_lat} />
                        </div>
                    </fieldset>
                </div>

                <DialogFooter class="shrink-0">
                    {#if tanpaPic}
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
                            disabled={processing || barang === "" || pd === ""}
                            data-test="pasang-submit-button"
                        >
                            Simpan Pemasangan
                        </Button>
                    {/if}
                </DialogFooter>
            {/snippet}
        </Form>
    </DialogContent>
</Dialog>
