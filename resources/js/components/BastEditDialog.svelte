<script lang="ts">
    import { Form } from "@inertiajs/svelte";
    import MapPin from "@lucide/svelte/icons/map-pin";
    import { untrack } from "svelte";
    import { toast } from "svelte-sonner";
    import BastController from "@/actions/App/Http/Controllers/Distribusi/BastController";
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

    type Pihak = {
        nama: string;
        nip: string | null;
        jabatan: string | null;
    };
    type EditData = {
        id: number;
        nomor_bast: string;
        tipe: "penyerahan" | "penarikan";
        tipe_label: string;
        perangkat_daerah_nama: string;
        jumlah_barang: number;
        tanggal: string | null;
        tempat: string | null;
        catatan: string | null;
        pihak_satu: Pihak;
        pihak_dua: Pihak;
        pic_id: number | null;
        pic_aktif: boolean;
        lokasi_penempatan: string | null;
        koordinat: string | null;
        pics: { id: number; nama: string; jabatan: string | null }[];
    };

    let {
        open = $bindable(false),
        bastId,
    }: {
        open?: boolean;
        bastId: number | null;
    } = $props();

    let data = $state<EditData | null>(null);
    let loading = $state(false);
    let loadError = $state<string | null>(null);
    let loadToken = 0;

    // Controlled fields: the NIP/jabatan warning and the PIC switch depend on them.
    let pic = $state("");
    let satuNip = $state("");
    let satuJabatan = $state("");
    let duaNama = $state("");
    let duaNip = $state("");
    let duaJabatan = $state("");
    let koordinat = $state("");
    let locating = $state(false);

    // Every time the dialog opens, load the current values of this BAST.
    $effect(() => {
        if (open && bastId !== null) {
            const id = bastId;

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
        locating = false;

        try {
            const res = await fetch(BastController.editData.url(id), {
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
                loadError = body?.message ?? "Data BAST tidak dapat dimuat.";

                return;
            }

            data = body as EditData;
            pic = String(body.pic_id ?? "");
            satuNip = body.pihak_satu.nip ?? "";
            satuJabatan = body.pihak_satu.jabatan ?? "";
            duaNama = body.pihak_dua.nama ?? "";
            duaNip = body.pihak_dua.nip ?? "";
            duaJabatan = body.pihak_dua.jabatan ?? "";
            koordinat = body.koordinat ?? "";
        } catch {
            if (token === loadToken) {
                loadError =
                    "Data BAST tidak dapat dimuat. Periksa koneksi lalu coba lagi.";
            }
        } finally {
            if (token === loadToken) {
                loading = false;
            }
        }
    }

    const picOptions = $derived.by(() => {
        if (!data) {
            return [];
        }

        const options = data.pics.map((p) => ({
            value: String(p.id),
            label: p.nama,
            hint: p.jabatan,
        }));

        // The PIC of this BAST may have been deactivated since; keep it selectable.
        if (data.pic_id !== null && !data.pic_aktif) {
            options.unshift({
                value: String(data.pic_id),
                label: `${data.pihak_dua.nama} (nonaktif)`,
                hint: data.pihak_dua.jabatan,
            });
        }

        return options;
    });

    // A different PIC: the server refills Pihak Kedua from that PIC.
    const gantiPic = $derived(
        data !== null && pic !== "" && pic !== String(data.pic_id ?? ""),
    );

    const nipJabatanKosong = $derived(
        satuNip.trim() === "" ||
            satuJabatan.trim() === "" ||
            (!gantiPic && (duaNip.trim() === "" || duaJabatan.trim() === "")),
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
</script>

<Dialog bind:open>
    <DialogContent
        class="max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)] sm:max-w-2xl"
    >
        <DialogHeader>
            <DialogTitle>Edit BAST</DialogTitle>
            <DialogDescription>
                {#if data}
                    <span class="font-mono break-all">{data.nomor_bast}</span>
                    · {data.tipe_label} · {data.perangkat_daerah_nama} ·
                    {data.jumlah_barang} perangkat
                {:else}
                    Ubah data draft BAST.
                {/if}
            </DialogDescription>
        </DialogHeader>

        {#if loading}
            <div
                class="flex items-center justify-center gap-2 py-10 text-sm text-muted-foreground"
            >
                <Spinner class="size-4" />
                Memuat data BAST…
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
            <Form
                {...BastController.update.form(data.id)}
                class="flex min-h-0 flex-col gap-4"
                options={{ preserveScroll: true }}
                onSuccess={() => (open = false)}
            >
                {#snippet children({ errors, processing })}
                    <!-- Only this body scrolls; the header above and the footer below stay put. -->
                    <div
                        class="-m-1 min-h-0 flex-1 space-y-4 overflow-y-auto p-1"
                    >
                        {#if errors.bast}
                            <Alert variant="destructive">
                                <AlertDescription
                                    class="text-destructive whitespace-pre-line"
                                >
                                    {errors.bast}
                                </AlertDescription>
                            </Alert>
                        {/if}

                        {#if nipJabatanKosong}
                            <Alert>
                                <AlertDescription>
                                    NIP atau jabatan yang kosong akan tercetak
                                    kosong di dokumen BAST. Perubahan tetap bisa
                                    disimpan.
                                </AlertDescription>
                            </Alert>
                        {/if}

                        <!-- Pihak Kesatu -->
                        <div
                            class="grid gap-4 border-b border-slate-200 pb-4 dark:border-slate-800"
                        >
                            <h3
                                class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                            >
                                Pihak Kesatu (Petugas)
                            </h3>
                            <div class="grid gap-4 sm:grid-cols-3">
                                <div class="grid content-start gap-2">
                                    <Label for="bast-edit-satu-nama">
                                        Nama
                                        <span class="text-destructive">*</span>
                                    </Label>
                                    <Input
                                        id="bast-edit-satu-nama"
                                        name="pihak_satu_nama"
                                        value={data.pihak_satu.nama}
                                        maxlength={255}
                                        autocomplete="off"
                                        required
                                    />
                                    <InputError
                                        message={errors.pihak_satu_nama}
                                    />
                                </div>
                                <div class="grid content-start gap-2">
                                    <Label for="bast-edit-satu-nip">NIP</Label>
                                    <Input
                                        id="bast-edit-satu-nip"
                                        name="pihak_satu_nip"
                                        bind:value={satuNip}
                                        maxlength={30}
                                        autocomplete="off"
                                    />
                                    <InputError
                                        message={errors.pihak_satu_nip}
                                    />
                                </div>
                                <div class="grid content-start gap-2">
                                    <Label for="bast-edit-satu-jabatan">
                                        Jabatan
                                    </Label>
                                    <Input
                                        id="bast-edit-satu-jabatan"
                                        name="pihak_satu_jabatan"
                                        bind:value={satuJabatan}
                                        maxlength={150}
                                        autocomplete="off"
                                    />
                                    <InputError
                                        message={errors.pihak_satu_jabatan}
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Pihak Kedua -->
                        <div
                            class="grid gap-4 border-b border-slate-200 pb-4 dark:border-slate-800"
                        >
                            <h3
                                class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                            >
                                Pihak Kedua (PIC Perangkat Daerah)
                            </h3>
                            <div class="grid content-start gap-2">
                                <Label for="bast-edit-pic">
                                    PIC
                                    <span class="text-destructive">*</span>
                                </Label>
                                <SearchableSelect
                                    id="bast-edit-pic"
                                    name="pic_id"
                                    bind:value={pic}
                                    options={picOptions}
                                    placeholder="Pilih PIC…"
                                    emptyText="Perangkat daerah ini belum punya PIC aktif."
                                    required
                                />
                                {#if gantiPic}
                                    <p class="text-xs text-muted-foreground">
                                        Nama, NIP, dan jabatan Pihak Kedua diisi
                                        otomatis dari data PIC yang dipilih.
                                    </p>
                                {/if}
                                <InputError message={errors.pic_id} />
                            </div>
                            <div class="grid gap-4 sm:grid-cols-3">
                                <div class="grid content-start gap-2">
                                    <Label for="bast-edit-dua-nama">
                                        Nama
                                        <span class="text-destructive">*</span>
                                    </Label>
                                    <Input
                                        id="bast-edit-dua-nama"
                                        name="pihak_dua_nama"
                                        bind:value={duaNama}
                                        maxlength={255}
                                        autocomplete="off"
                                        disabled={gantiPic}
                                        required={!gantiPic}
                                    />
                                    <InputError
                                        message={errors.pihak_dua_nama}
                                    />
                                </div>
                                <div class="grid content-start gap-2">
                                    <Label for="bast-edit-dua-nip">NIP</Label>
                                    <Input
                                        id="bast-edit-dua-nip"
                                        name="pihak_dua_nip"
                                        bind:value={duaNip}
                                        maxlength={30}
                                        autocomplete="off"
                                        disabled={gantiPic}
                                    />
                                    <InputError
                                        message={errors.pihak_dua_nip}
                                    />
                                </div>
                                <div class="grid content-start gap-2">
                                    <Label for="bast-edit-dua-jabatan">
                                        Jabatan
                                    </Label>
                                    <Input
                                        id="bast-edit-dua-jabatan"
                                        name="pihak_dua_jabatan"
                                        bind:value={duaJabatan}
                                        maxlength={150}
                                        autocomplete="off"
                                        disabled={gantiPic}
                                    />
                                    <InputError
                                        message={errors.pihak_dua_jabatan}
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Dokumen -->
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid content-start gap-2">
                                <Label for="bast-edit-tanggal">
                                    Tanggal BAST
                                    <span class="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="bast-edit-tanggal"
                                    name="tanggal"
                                    type="date"
                                    value={data.tanggal ?? ""}
                                    required
                                />
                                <InputError message={errors.tanggal} />
                            </div>

                            <div class="grid content-start gap-2">
                                <Label for="bast-edit-tempat">
                                    Tempat ttd BAST
                                    <span class="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="bast-edit-tempat"
                                    name="tempat"
                                    value={data.tempat ?? ""}
                                    maxlength={200}
                                    placeholder="Mis. Ponorogo"
                                    autocomplete="off"
                                    required
                                />
                                <InputError message={errors.tempat} />
                            </div>
                        </div>

                        {#if data.tipe === "penyerahan"}
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="grid content-start gap-2">
                                    <Label for="bast-edit-lokasi">
                                        Lokasi Instalasi
                                        <span class="text-destructive">*</span>
                                    </Label>
                                    <Input
                                        id="bast-edit-lokasi"
                                        name="lokasi_penempatan"
                                        value={data.lokasi_penempatan ?? ""}
                                        maxlength={200}
                                        placeholder="Mis. Ruang Server Lt. 2, Rak Utama"
                                        autocomplete="off"
                                        required
                                    />
                                    <p class="text-xs text-muted-foreground">
                                        Berlaku untuk semua perangkat di BAST
                                        ini.
                                    </p>
                                    <InputError
                                        message={errors.lokasi_penempatan}
                                    />
                                </div>

                                <div class="grid content-start gap-2">
                                    <Label for="bast-edit-koordinat">
                                        Koordinat
                                    </Label>
                                    <div class="flex items-center gap-2">
                                        <Input
                                            id="bast-edit-koordinat"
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
                        {/if}

                        <div class="grid gap-2">
                            <Label for="bast-edit-catatan">Catatan</Label>
                            <Textarea
                                id="bast-edit-catatan"
                                name="catatan"
                                value={data.catatan ?? ""}
                                maxlength={1000}
                                rows={3}
                            />
                            <p class="text-xs text-muted-foreground">
                                Catatan untuk BAST ini.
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
                            data-test="bast-edit-submit-button"
                        >
                            Simpan Perubahan
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>
