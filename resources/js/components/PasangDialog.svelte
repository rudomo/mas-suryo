<script module lang="ts">
    export type PasangOptions = {
        barangs: {
            id: number;
            nama: string;
            serial: string | null;
            kode: string;
            kategori_nama: string;
        }[];
        perangkatDaerahs: { id: number; nama: string; kode: string | null }[];
        pics: {
            id: number;
            perangkat_daerah_id: number;
            nama: string;
            jabatan: string | null;
        }[];
    };
</script>

<script lang="ts">
    import { Form } from "@inertiajs/svelte";
    import MapPin from "@lucide/svelte/icons/map-pin";
    import { toast } from "svelte-sonner";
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
    import { Textarea } from "@/components/ui/textarea";

    let {
        open = $bindable(false),
        options,
        initialBarangId = null,
    }: {
        open?: boolean;
        options: PasangOptions;
        initialBarangId?: number | null;
    } = $props();

    /** Today as YYYY-MM-DD in the browser's local time zone. */
    function todayLocal(): string {
        const d = new Date();
        const pad = (n: number) => String(n).padStart(2, "0");

        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    }

    let barangIds = $state<string[]>([]);
    let pd = $state("");
    let pic = $state("");
    let tanggal = $state(todayLocal());
    let koordinat = $state("");
    let locating = $state(false);

    // Each time the dialog opens, start from scratch (optionally with one device preselected).
    $effect(() => {
        if (open) {
            barangIds =
                initialBarangId !== null ? [String(initialBarangId)] : [];
            pd = "";
            pic = "";
            tanggal = todayLocal();
            koordinat = "";
            locating = false;
        }
    });

    const barangOptions = $derived(
        options.barangs.map((b) => ({
            value: String(b.id),
            label: `${b.nama} — ${b.kategori_nama}`,
            hint: b.serial ? `SN: ${b.serial}` : null,
            keywords: b.kode,
            chipPrefix: b.kategori_nama,
            chipLabel: b.nama,
            chipHint: b.kode,
        })),
    );

    const pdOptions = $derived(
        options.perangkatDaerahs.map((p) => ({
            value: String(p.id),
            label: p.nama,
            hint: p.kode,
        })),
    );

    const picOptions = $derived(
        options.pics
            .filter((p) => String(p.perangkat_daerah_id) === pd)
            .map((p) => ({
                value: String(p.id),
                label: p.nama,
                // hint: p.jabatan,
            })),
    );

    const picEmptyText = $derived(
        pd === ""
            ? "Pilih perangkat daerah terlebih dahulu."
            : "Perangkat daerah ini belum punya PIC aktif. Buat undangan PIC terlebih dahulu.",
    );

    // A new perangkat daerah: preselect its first PIC (or clear the choice).
    function onPdChange(value: string) {
        pic = String(
            options.pics.find((p) => String(p.perangkat_daerah_id) === value)
                ?.id ?? "",
        );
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
</script>

<Dialog bind:open>
    <DialogContent
        class="max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)] sm:max-w-2xl"
    >
        <DialogHeader>
            <DialogTitle>Pemasangan Perangkat &amp; BAST</DialogTitle>
            <DialogDescription>
                Catat pemasangan perangkat di perangkat daerah. Draft BAST
                dibuat otomatis.
            </DialogDescription>
        </DialogHeader>

        <Form
            {...PerangkatTerpasangController.store.form()}
            class="flex min-h-0 flex-col gap-4"
            options={{ preserveScroll: true }}
            onSuccess={() => (open = false)}
        >
            {#snippet children({ errors, processing })}
                {@const barangError =
                    errors.barang_ids ??
                    Object.entries(errors).find(([key]) =>
                        key.startsWith("barang_ids."),
                    )?.[1]}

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

                    <div
                        class="grid gap-2 pb-4 border-b border-slate-200 dark:border-slate-800"
                    >
                        <Label for="pasang-barang">
                            Daftar Perangkat
                            <span class="text-destructive">*</span>
                        </Label>
                        <MultiSelect
                            id="pasang-barang"
                            name="barang_ids[]"
                            bind:value={barangIds}
                            options={barangOptions}
                            placeholder="Cari nama perangkat, SN, atau kode…"
                            emptyText="Tidak ada perangkat yang tersedia."
                            hideHintOnMobile
                        />
                        <InputError message={barangError} />
                    </div>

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

                        <div class="grid content-start gap-2">
                            <Label for="pasang-pic">
                                PIC Perangkat Daerah
                                <span class="text-destructive">*</span>
                            </Label>
                            <SearchableSelect
                                id="pasang-pic"
                                name="pic_id"
                                bind:value={pic}
                                options={picOptions}
                                placeholder="Pilih PIC…"
                                emptyText={picEmptyText}
                                required
                                hideHintOnMobile
                            />
                            <InputError message={errors.pic_id} />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid content-start gap-2">
                            <Label for="pasang-tanggal">
                                Tanggal Pemasangan
                                <span class="text-destructive">*</span>
                            </Label>
                            <Input
                                id="pasang-tanggal"
                                name="tanggal"
                                type="date"
                                bind:value={tanggal}
                                required
                            />
                            <InputError message={errors.tanggal} />
                        </div>

                        <div class="grid content-start gap-2">
                            <Label for="pasang-tempat">
                                Tempat ttd BAST
                                <span class="text-destructive">*</span>
                            </Label>
                            <Input
                                id="pasang-tempat"
                                name="tempat"
                                maxlength={200}
                                placeholder="Mis. Ponorogo"
                                autocomplete="off"
                                required
                            />
                            <InputError message={errors.tempat} />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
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
                            <p class="text-xs text-muted-foreground">
                                Berlaku untuk semua perangkat yang dipilih.
                            </p>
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
                            <p class="text-xs text-muted-foreground">
                                Opsional. Format: latitude, longitude.
                            </p>
                            <InputError message={errors.long_lat} />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="pasang-catatan">Catatan</Label>
                        <Textarea
                            id="pasang-catatan"
                            name="catatan"
                            maxlength={1000}
                            rows={3}
                        />
                        <p class="text-xs text-muted-foreground">
                            Catatan untuk BAST ini. Dapat diubah saat BAST
                            diedit.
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
                        disabled={processing}
                        data-test="pasang-submit-button"
                    >
                        Simpan Pemasangan
                    </Button>
                </DialogFooter>
            {/snippet}
        </Form>
    </DialogContent>
</Dialog>
