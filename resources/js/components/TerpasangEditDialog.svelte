<script lang="ts">
    import { Form } from "@inertiajs/svelte";
    import MapPin from "@lucide/svelte/icons/map-pin";
    import { untrack } from "svelte";
    import { toast } from "svelte-sonner";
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
    import { Textarea } from "@/components/ui/textarea";

    type Item = {
        id: number;
        nama: string;
        kode: string;
        kondisi_id: number;
        kondisi_nama: string;
        lokasi_penempatan: string;
        koordinat: string | null;
        catatan: string | null;
        nomor_bast: string;
        bisa_ubah_kondisi: boolean;
        bast_ada_berkas: boolean;
    };
    type KondisiOption = { id: number; kondisi: string };

    let {
        open = $bindable(false),
        stay,
        kondisiOptions,
    }: {
        open?: boolean;
        stay: Item | null;
        kondisiOptions: KondisiOption[];
    } = $props();

    let kondisi = $state("");
    let koordinat = $state("");
    let locating = $state(false);

    // Every time the dialog opens, start from the current values of this item.
    $effect(() => {
        if (open && stay) {
            const s = stay;

            untrack(() => {
                kondisi = String(s.kondisi_id);
                koordinat = s.koordinat ?? "";
                locating = false;
            });
        }
    });

    const baikId = $derived(
        kondisiOptions.find((k) => k.kondisi === "Baik")?.id ?? null,
    );

    // Hilang is handled by the missing-device flow (a later stage), so it is not offered here.
    const kondisiOpts = $derived.by(() => {
        const opts = kondisiOptions
            .filter((k) => k.kondisi !== "Hilang")
            .map((k) => ({
                value: String(k.id),
                label: k.kondisi,
                hint: null as string | null,
            }));

        if (stay && !opts.some((o) => o.value === String(stay.kondisi_id))) {
            opts.unshift({
                value: String(stay.kondisi_id),
                label: stay.kondisi_nama,
                hint: null,
            });
        }

        return opts;
    });

    const bukanBaik = $derived(
        stay !== null &&
            stay.bisa_ubah_kondisi &&
            baikId !== null &&
            kondisi !== "" &&
            kondisi !== String(baikId),
    );

    // Changing the kondisi removes the file already uploaded on the BAST.
    const berkasDihapus = $derived(
        stay !== null &&
            stay.bast_ada_berkas &&
            stay.bisa_ubah_kondisi &&
            kondisi !== "" &&
            kondisi !== String(stay.kondisi_id),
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
        class="max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)] sm:max-w-xl"
    >
        <DialogHeader>
            <DialogTitle>Edit Perangkat</DialogTitle>
            <DialogDescription>
                {#if stay}
                    {stay.nama} ·
                    <span class="font-mono break-all">{stay.kode}</span>
                    · BAST
                    <span class="font-mono break-all">{stay.nomor_bast}</span>
                {:else}
                    Ubah data perangkat terpasang.
                {/if}
            </DialogDescription>
        </DialogHeader>

        {#if stay}
            <Form
                {...PerangkatTerpasangController.update.form(stay.id)}
                class="flex min-h-0 flex-col gap-4"
                options={{ preserveScroll: true }}
                onSuccess={() => (open = false)}
            >
                {#snippet children({ errors, processing })}
                    <!-- Only this body scrolls; the header above and the footer below stay put. -->
                    <div
                        class="-m-1 min-h-0 flex-1 space-y-4 overflow-y-auto p-1"
                    >
                        {#if errors.terpasang}
                            <Alert variant="destructive">
                                <AlertDescription
                                    class="text-destructive whitespace-pre-line"
                                >
                                    {errors.terpasang}
                                </AlertDescription>
                            </Alert>
                        {/if}

                        <!-- Kondisi -->
                        <div class="grid content-start gap-2">
                            <Label for="terpasang-edit-kondisi">Kondisi</Label>
                            {#if stay.bisa_ubah_kondisi}
                                <SearchableSelect
                                    id="terpasang-edit-kondisi"
                                    name="kondisi_id"
                                    bind:value={kondisi}
                                    options={kondisiOpts}
                                    placeholder="Pilih kondisi…"
                                    required
                                />
                                {#if bukanBaik}
                                    <p class="text-xs text-muted-foreground">
                                        BAST tidak dapat diselesaikan selama ada
                                        perangkat yang tidak berkondisi Baik.
                                        Perubahan ini juga tercatat di riwayat
                                        kondisi perangkat.
                                    </p>
                                {/if}
                                {#if berkasDihapus}
                                    <p class="text-xs text-destructive">
                                        BAST ini sudah memiliki berkas bertanda
                                        tangan. Mengubah kondisi menghapus
                                        berkas tersebut dan harus diunggah
                                        ulang.
                                    </p>
                                {/if}
                            {:else}
                                <p class="text-sm font-medium">
                                    {stay.kondisi_nama}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    Kondisi tidak dapat diubah karena BAST sudah
                                    selesai.
                                </p>
                            {/if}
                            <InputError message={errors.kondisi_id} />
                        </div>

                        <!-- Lokasi dan koordinat -->
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid content-start gap-2">
                                <Label for="terpasang-edit-lokasi">
                                    Lokasi Instalasi
                                    <span class="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="terpasang-edit-lokasi"
                                    name="lokasi_penempatan"
                                    value={stay.lokasi_penempatan}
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
                                <Label for="terpasang-edit-koordinat">
                                    Koordinat
                                </Label>
                                <div class="flex items-center gap-2">
                                    <Input
                                        id="terpasang-edit-koordinat"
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

                        <!-- Catatan perubahan -->
                        <div class="grid gap-2">
                            <Label for="terpasang-edit-catatan">
                                Catatan perubahan
                                <span class="text-destructive">*</span>
                            </Label>
                            <p class="text-xs text-muted-foreground">
                                Catatan saat ini:
                                <span class="whitespace-pre-line">
                                    {stay.catatan || "belum ada"}
                                </span>
                            </p>
                            <Textarea
                                id="terpasang-edit-catatan"
                                name="catatan"
                                maxlength={1000}
                                rows={3}
                                placeholder="Apa yang diubah dan kenapa"
                                required
                            />
                            <p class="text-xs text-muted-foreground">
                                Wajib diisi setiap kali. Catatan baru
                                menggantikan yang lama; yang lama tetap
                                tersimpan di log.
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
                            data-test="terpasang-edit-submit-button"
                        >
                            Simpan Perubahan
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>
