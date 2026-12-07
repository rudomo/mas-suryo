<script lang="ts">
    import { Form } from "@inertiajs/svelte";
    import { untrack } from "svelte";
    import PerangkatTerpasangController from "@/actions/App/Http/Controllers/Distribusi/PerangkatTerpasangController";
    import InputError from "@/components/InputError.svelte";
    import KondisiBadge from "@/components/KondisiBadge.svelte";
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
    import { Spinner } from "@/components/ui/spinner";
    import { Textarea } from "@/components/ui/textarea";

    type Item = {
        id: number;
        nama: string;
        kode: string;
        kondisi_id: number;
        kondisi_nama: string;
        nomor_bast: string;
        status: "draft" | "terunggah" | "selesai" | "kadaluarsa";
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

    // Every time the dialog opens, start with nothing chosen.
    $effect(() => {
        if (open && stay) {
            untrack(() => {
                kondisi = "";
            });
        }
    });

    const baikId = $derived(
        kondisiOptions.find((k) => k.kondisi === "Baik")?.id ?? null,
    );

    // Hilang belongs to the missing-device flow (a later stage); the current kondisi is not offered.
    const opsi = $derived(
        kondisiOptions
            .filter(
                (k) =>
                    k.kondisi !== "Hilang" &&
                    (stay === null || k.id !== stay.kondisi_id),
            )
            .map((k) => ({
                value: String(k.id),
                label: k.kondisi,
                hint: null as string | null,
            })),
    );

    const belumSelesai = $derived(
        stay !== null && stay.status !== "selesai",
    );
    // On a draft or terunggah BAST a kondisi change removes the uploaded file.
    const berkasDihapus = $derived(belumSelesai && stay?.bast_ada_berkas);
    const bukanBaik = $derived(
        belumSelesai &&
            baikId !== null &&
            kondisi !== "" &&
            kondisi !== String(baikId),
    );
</script>

<Dialog bind:open>
    <DialogContent
        class="max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)] sm:max-w-lg"
    >
        <DialogHeader>
            <DialogTitle>Ubah Kondisi</DialogTitle>
            <DialogDescription>
                {#if stay}
                    {stay.nama} ·
                    <span class="font-mono break-all">{stay.kode}</span>
                    · BAST
                    <span class="font-mono break-all">{stay.nomor_bast}</span>
                {:else}
                    Ubah kondisi perangkat terpasang.
                {/if}
            </DialogDescription>
        </DialogHeader>

        {#if stay}
            <Form
                {...PerangkatTerpasangController.kondisi.form(stay.id)}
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

                        {#if berkasDihapus}
                            <Alert>
                                <AlertDescription>
                                    BAST ini sudah memiliki berkas bertanda
                                    tangan. Mengubah kondisi menghapus berkas
                                    tersebut dan harus diunggah ulang.
                                </AlertDescription>
                            </Alert>
                        {/if}

                        <div class="grid content-start gap-2">
                            <span class="text-sm font-medium">
                                Kondisi saat ini
                            </span>
                            <div>
                                <KondisiBadge nama={stay.kondisi_nama} />
                            </div>
                        </div>

                        <div class="grid content-start gap-2">
                            <Label for="terpasang-kondisi-baru">
                                Kondisi baru
                                <span class="text-destructive">*</span>
                            </Label>
                            <SearchableSelect
                                id="terpasang-kondisi-baru"
                                name="kondisi_id"
                                bind:value={kondisi}
                                options={opsi}
                                placeholder="Pilih kondisi baru…"
                                required
                            />
                            {#if bukanBaik}
                                <p class="text-xs text-muted-foreground">
                                    BAST tidak dapat diselesaikan selama ada
                                    perangkat yang tidak berkondisi Baik.
                                </p>
                            {/if}
                            {#if !belumSelesai}
                                <p class="text-xs text-muted-foreground">
                                    BAST sudah selesai. Kondisi saat serah
                                    terima tetap tercatat di BAST; perubahan ini
                                    hanya tercatat di riwayat kondisi perangkat.
                                </p>
                            {/if}
                            <InputError message={errors.kondisi_id} />
                        </div>

                        <div class="grid gap-2">
                            <Label for="terpasang-kondisi-catatan">
                                Catatan perubahan kondisi
                                <span class="text-destructive">*</span>
                            </Label>
                            <Textarea
                                id="terpasang-kondisi-catatan"
                                name="catatan"
                                maxlength={1000}
                                rows={3}
                                placeholder="Mis. jatuh saat pemasangan, layar pecah"
                                required
                            />
                            <p class="text-xs text-muted-foreground">
                                Tersimpan di riwayat kondisi perangkat bersama
                                nama Anda dan waktunya.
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
                            disabled={processing || kondisi === ""}
                            data-test="terpasang-kondisi-submit-button"
                        >
                            {#if processing}<Spinner class="size-4" />{/if}
                            Simpan Kondisi
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>
