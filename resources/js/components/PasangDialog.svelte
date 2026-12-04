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
    import { Label } from "@/components/ui/label";

    let {
        open = $bindable(false),
        options,
        initialBarangId = null,
    }: {
        open?: boolean;
        options: PasangOptions;
        initialBarangId?: number | null;
    } = $props();

    let barangIds = $state<string[]>([]);
    let pd = $state("");
    let pic = $state("");

    // Each time the dialog opens, start from scratch (optionally with one device preselected).
    $effect(() => {
        if (open) {
            barangIds =
                initialBarangId !== null ? [String(initialBarangId)] : [];
            pd = "";
            pic = "";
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
</script>

<Dialog bind:open>
    <DialogContent class="sm:max-w-2xl">
        <DialogHeader>
            <DialogTitle>Pemasangan Perangkat &amp; BAST</DialogTitle>
            <DialogDescription>
                Catat pemasangan perangkat di perangkat daerah. Draft BAST
                dibuat otomatis.
            </DialogDescription>
        </DialogHeader>

        <Form
            {...PerangkatTerpasangController.store.form()}
            class="space-y-4"
            options={{ preserveScroll: true }}
            onSuccess={() => (open = false)}
        >
            {#snippet children({ errors, processing })}
                {#if errors.pasang}
                    <Alert variant="destructive">
                        <AlertDescription
                            class="text-destructive whitespace-pre-line"
                        >
                            {errors.pasang}
                        </AlertDescription>
                    </Alert>
                {/if}

                <div class="grid gap-2">
                    <Label for="pasang-barang">
                        Daftar Perangkat <span class="text-destructive">*</span>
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
                    <!-- <p class="text-xs text-muted-foreground">
                        Menampilkan perangkat di gudang yang belum terdistribusi
                        dan berkondisi Baik.
                    </p> -->
                    <InputError message={errors.barang_ids} />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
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

                    <div class="grid gap-2">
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
                        />
                        <InputError message={errors.pic_id} />
                    </div>
                </div>

                <DialogFooter>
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
