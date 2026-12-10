<script lang="ts">
    import { Form } from "@inertiajs/svelte";
    import { untrack } from "svelte";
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
    type Orang = {
        id: number;
        nama: string;
        nip: string | null;
        jabatan: string | null;
    };
    type EditData = {
        id: number;
        /** Null while a kehilangan letter has no number yet. */
        nomor_bast: string | null;
        tipe: "penyerahan" | "penarikan" | "kehilangan";
        tipe_label: string;
        perangkat_daerah_nama: string;
        jumlah_barang: number;
        tanggal: string | null;
        tempat: string | null;
        catatan: string | null;
        ada_berkas: boolean;
        /** Null for a kehilangan letter (it has no Pihak Kesatu). */
        pihak_satu: Pihak | null;
        pihak_dua: Pihak;
        petugas_id: number | null;
        petugas_aktif: boolean;
        petugas: Orang[];
        pic_id: number | null;
        pic_aktif: boolean;
        pics: Orang[];
        /* Kehilangan only (absent on the other types). */
        tanggal_hilang?: string | null;
        nomor_urut?: number | null;
        nomor_sementara?: boolean;
        kode_surat?: string | null;
        tahun_surat?: number | null;
        nomor_awalan?: string | null;
        nomor_akhiran?: string | null;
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

    let petugas = $state("");
    let pic = $state("");
    // Kept in state so the number hint follows the signing date and the typed counter.
    let tanggalSurat = $state("");
    let nomorUrut = $state("");

    const kehilangan = $derived(data?.tipe === "kehilangan");
    const hariIni = new Date().toLocaleDateString("sv-SE"); // yyyy-mm-dd, local time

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
            petugas = String(body.petugas_id ?? "");
            pic = String(body.pic_id ?? "");
            tanggalSurat = body.tanggal ?? "";
            nomorUrut = body.nomor_urut != null ? String(body.nomor_urut) : "";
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

    type Opsi = {
        value: string;
        label: string;
        hint: string | null;
        nip: string | null;
        jabatan: string | null;
    };

    /** Options for a person select; keeps the person already on this BAST even if no longer listed. */
    function opsi(
        daftar: Orang[],
        id: number | null,
        aktif: boolean,
        salinan: Pihak | null,
    ): Opsi[] {
        const hasil: Opsi[] = daftar.map((o) => ({
            value: String(o.id),
            label: o.nama,
            hint: o.jabatan,
            nip: o.nip,
            jabatan: o.jabatan,
        }));

        if (id !== null && !aktif && salinan) {
            hasil.unshift({
                value: String(id),
                label: `${salinan.nama} (nonaktif)`,
                hint: salinan.jabatan,
                nip: salinan.nip,
                jabatan: salinan.jabatan,
            });
        }

        return hasil;
    }

    const petugasOptions = $derived(
        data
            ? opsi(
                  data.petugas,
                  data.petugas_id,
                  data.petugas_aktif,
                  data.pihak_satu,
              )
            : [],
    );
    const picOptions = $derived(
        data
            ? opsi(data.pics, data.pic_id, data.pic_aktif, data.pihak_dua)
            : [],
    );
    const petugasDipilih = $derived(
        petugasOptions.find((o) => o.value === petugas) ?? null,
    );
    const picDipilih = $derived(
        picOptions.find((o) => o.value === pic) ?? null,
    );

    // Who has an empty NIP or jabatan (it would print empty on the BAST).
    const kosong = $derived.by(() => {
        const hasil: string[] = [];

        if (
            petugasDipilih &&
            (!petugasDipilih.nip || !petugasDipilih.jabatan)
        ) {
            hasil.push(`Pihak Kesatu (${petugasDipilih.label})`);
        }

        if (picDipilih && (!picDipilih.nip || !picDipilih.jabatan)) {
            hasil.push(`Pihak Kedua (${picDipilih.label})`);
        }

        return hasil;
    });

    /** The full letter number as it will be saved; the year follows the signing date field. */
    const nomorLengkap = $derived.by(() => {
        if (!data || data.nomor_awalan == null || data.nomor_akhiran == null) {
            return null;
        }

        const tahun =
            tanggalSurat.slice(0, 4) || String(data.tahun_surat ?? "…");

        return `${data.nomor_awalan}${nomorUrut || "…"}${data.nomor_akhiran.replace("{tahun}", tahun)}`;
    });

    function saringAngka(event: Event & { currentTarget: HTMLInputElement }) {
        const bersih = event.currentTarget.value.replace(/\D/g, "").slice(0, 5);

        event.currentTarget.value = bersih;
        nomorUrut = bersih;
    }
</script>

<Dialog bind:open>
    <DialogContent
        class="max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)] sm:max-w-2xl"
    >
        <DialogHeader>
            <DialogTitle>
                {kehilangan ? "Edit Surat Kehilangan" : "Edit BAST"}
            </DialogTitle>
            <DialogDescription>
                {#if data}
                    {#if data.nomor_bast}
                        <span class="font-mono break-all">
                            {data.nomor_bast}
                        </span>
                    {:else}
                        <span class="italic">Belum bernomor</span>
                    {/if}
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

                        {#if data?.ada_berkas}
                            <Alert>
                                <AlertDescription>
                                    {#if kehilangan}
                                        Surat ini sudah memiliki berkas bertanda
                                        tangan. Jika data surat berubah, berkas
                                        tersebut dihapus dan harus diunggah
                                        ulang. Mengubah nomor urut saja atau
                                        menyimpan tanpa perubahan mempertahankan
                                        berkas.
                                    {:else}
                                        BAST ini sudah memiliki berkas bertanda
                                        tangan. Jika ada data yang berubah,
                                        berkas tersebut dihapus dan harus
                                        diunggah ulang. Menyimpan tanpa
                                        perubahan mempertahankan berkas.
                                    {/if}
                                </AlertDescription>
                            </Alert>
                        {/if}

                        {#if kosong.length > 0}
                            <Alert>
                                <AlertDescription>
                                    NIP atau jabatan {kosong.join(" dan ")}
                                    masih kosong dan akan tercetak kosong di BAST.
                                    Data ini diisi dari Kisara. Setelah dilengkapi,
                                    buka Edit lagi lalu simpan untuk memperbarui.
                                </AlertDescription>
                            </Alert>
                        {/if}

                        {#if !kehilangan}
                            <!-- Pihak Kesatu -->
                            <div class="grid content-start gap-2">
                                <Label for="bast-edit-petugas">
                                    Pihak Kesatu (Petugas)
                                    <span class="text-destructive">*</span>
                                </Label>
                                <SearchableSelect
                                    id="bast-edit-petugas"
                                    name="user_id"
                                    bind:value={petugas}
                                    options={petugasOptions}
                                    placeholder="Pilih petugas…"
                                    emptyText="Belum ada pengguna ber-peran admin atau teknisi."
                                    required
                                    hideHintOnMobile
                                />
                                <InputError message={errors.user_id} />
                            </div>
                        {/if}

                        <!-- Pihak Kedua -->
                        <div class="grid content-start gap-2">
                            <Label for="bast-edit-pic">
                                {kehilangan
                                    ? "PIC Perangkat Daerah"
                                    : "Pihak Kedua (PIC Perangkat Daerah)"}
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
                                hideHintOnMobile
                            />
                            <InputError message={errors.pic_id} />
                        </div>

                        {#if kehilangan}
                            <div class="grid content-start gap-2">
                                <Label for="bast-edit-tanggal-hilang">
                                    Tanggal Kehilangan
                                    <span class="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="bast-edit-tanggal-hilang"
                                    name="tanggal_hilang"
                                    type="date"
                                    max={hariIni}
                                    value={data?.tanggal_hilang ?? ""}
                                    required
                                />
                                <p class="text-xs text-muted-foreground">
                                    Satu tanggal untuk seluruh perangkat di
                                    surat ini.
                                </p>
                                <InputError message={errors.tanggal_hilang} />
                            </div>
                        {/if}

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid content-start gap-2">
                                <Label for="bast-edit-tanggal">
                                    {kehilangan
                                        ? "Tanggal Surat"
                                        : "Tanggal BAST"}
                                    <span class="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="bast-edit-tanggal"
                                    name="tanggal"
                                    type="date"
                                    bind:value={tanggalSurat}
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
                                    value={data?.tempat ?? ""}
                                    maxlength={200}
                                    placeholder="Mis. Ponorogo"
                                    autocomplete="off"
                                    required
                                />
                                <InputError message={errors.tempat} />
                            </div>
                        </div>

                        {#if kehilangan}
                            <div class="grid content-start gap-2">
                                <Label for="bast-edit-nomor-urut">
                                    Nomor urut surat
                                </Label>
                                <Input
                                    id="bast-edit-nomor-urut"
                                    name="nomor_urut"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    maxlength={5}
                                    placeholder="Mis. 12"
                                    value={nomorUrut}
                                    oninput={saringAngka}
                                />
                                {#if nomorLengkap}
                                    <p class="text-xs text-muted-foreground">
                                        Nomor surat:
                                        <span
                                            class="font-mono font-medium break-all text-foreground"
                                        >
                                            {nomorLengkap}
                                        </span>
                                    </p>
                                {/if}
                                <p class="text-xs text-muted-foreground">
                                    Isi angka urutnya saja (1 sampai 99999).
                                    Kosongkan jika surat belum bernomor.
                                </p>
                                <InputError message={errors.nomor_urut} />
                            </div>
                        {/if}

                        <div class="grid gap-2">
                            <Label for="bast-edit-catatan">Catatan</Label>
                            <Textarea
                                id="bast-edit-catatan"
                                name="catatan"
                                value={data?.catatan ?? ""}
                                maxlength={1000}
                                rows={3}
                            />
                            <p class="text-xs text-muted-foreground">
                                {#if kehilangan}
                                    Catatan untuk surat ini.
                                {:else}
                                    Catatan untuk BAST ini. Lokasi instalasi dan
                                    koordinat diubah dari halaman Perangkat
                                    Terpasang.
                                {/if}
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
