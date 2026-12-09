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
    import { Label } from "@/components/ui/label";
    import { Spinner } from "@/components/ui/spinner";
    import { Textarea } from "@/components/ui/textarea";

    type Item = {
        id: number;
        nama: string;
        kode: string;
        hilang: {
            id: number;
            kondisi_sebelum_id: number;
            nomor_surat: string | null;
            surat_ada_berkas: boolean;
            jumlah_item_surat: number;
        } | null;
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

    // Every time the dialog opens, preselect the kondisi the device had before it was lost.
    $effect(() => {
        if (open && stay?.hilang) {
            const awal = String(stay.hilang.kondisi_sebelum_id);

            untrack(() => {
                kondisi = kondisiOptions.some(
                    (k) => String(k.id) === awal && k.kondisi !== "Hilang",
                )
                    ? awal
                    : "";
            });
        }
    });

    // Hilang is never a valid answer here: the device is being found.
    const opsi = $derived(
        kondisiOptions
            .filter((k) => k.kondisi !== "Hilang")
            .map((k) => ({
                value: String(k.id),
                label: k.kondisi,
                hint: null as string | null,
            })),
    );
</script>

<Dialog bind:open>
    <DialogContent
        class="max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)] sm:max-w-lg"
    >
        <DialogHeader>
            <DialogTitle>Perangkat Ditemukan</DialogTitle>
            <DialogDescription>
                {#if stay}
                    {stay.nama} ·
                    <span class="font-mono break-all">{stay.kode}</span>
                {:else}
                    Tandai perangkat yang dilaporkan hilang sebagai ditemukan.
                {/if}
            </DialogDescription>
        </DialogHeader>

        {#if stay && stay.hilang}
            {@const h = stay.hilang}
            <Form
                {...HilangController.ditemukan.form(h.id)}
                class="flex min-h-0 flex-col gap-4"
                options={{ preserveScroll: true }}
                onSuccess={() => (open = false)}
            >
                {#snippet children({ errors, processing })}
                    <!-- Only this body scrolls; the header above and the footer below stay put. -->
                    <div
                        class="-m-1 min-h-0 flex-1 space-y-4 overflow-y-auto p-1"
                    >
                        {#if errors.ditemukan}
                            <Alert variant="destructive">
                                <AlertDescription
                                    class="text-destructive whitespace-pre-line"
                                >
                                    {errors.ditemukan}
                                </AlertDescription>
                            </Alert>
                        {/if}

                        <Alert>
                            <AlertDescription class="space-y-1.5">
                                <p>
                                    Perangkat dikeluarkan dari surat kehilangan
                                    {#if h.nomor_surat}
                                        <span class="font-mono break-all">
                                            {h.nomor_surat}
                                        </span>
                                    {:else}
                                        (belum bernomor)
                                    {/if}
                                    dan tetap terpasang di perangkat daerah.
                                </p>
                                {#if h.surat_ada_berkas}
                                    <p>
                                        Surat sudah memiliki berkas bertanda
                                        tangan. Berkas tersebut akan dihapus.
                                    </p>
                                {/if}
                                {#if h.jumlah_item_surat === 1}
                                    <p>
                                        Ini perangkat terakhir pada surat, jadi
                                        draft surat kehilangan ikut dihapus.
                                    </p>
                                {/if}
                            </AlertDescription>
                        </Alert>

                        <div class="grid content-start gap-2">
                            <Label for="temukan-kondisi">
                                Kondisi saat ditemukan
                                <span class="text-destructive">*</span>
                            </Label>
                            <SearchableSelect
                                id="temukan-kondisi"
                                name="kondisi_id"
                                bind:value={kondisi}
                                options={opsi}
                                placeholder="Pilih kondisi…"
                                required
                            />
                            <InputError message={errors.kondisi_id} />
                        </div>

                        <div class="grid gap-2">
                            <Label for="temukan-catatan">
                                Catatan
                                <span class="text-destructive">*</span>
                            </Label>
                            <Textarea
                                id="temukan-catatan"
                                name="catatan"
                                maxlength={1000}
                                rows={3}
                                placeholder="Mis. ditemukan di ruang arsip lantai 2"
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
                            data-test="temukan-submit-button"
                        >
                            {#if processing}<Spinner class="size-4" />{/if}
                            Tandai Ditemukan
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>
