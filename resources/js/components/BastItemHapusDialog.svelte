<script lang="ts">
    import { Form } from "@inertiajs/svelte";
    import BastPerangkatController from "@/actions/App/Http/Controllers/Distribusi/BastPerangkatController";
    import InputError from "@/components/InputError.svelte";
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

    let {
        open = $bindable(false),
        item,
        bast,
    }: {
        open?: boolean;
        /** The device row (its id is the distribusi_barangs id the server needs). */
        item: { id: number; nama: string; kode: string | null } | null;
        bast: {
            id: number;
            tipe: "penyerahan" | "penarikan" | "kehilangan";
            nomor_bast: string;
            /** Number of devices on the BAST; the last one takes the BAST with it. */
            jumlah: number;
            ada_berkas: boolean;
        };
    } = $props();

    const penarikan = $derived(bast.tipe === "penarikan");
</script>

<Dialog bind:open>
    <DialogContent class="sm:max-w-md">
        <DialogHeader>
            <DialogTitle>
                {penarikan
                    ? "Hapus perangkat dari BAST penarikan?"
                    : "Hapus perangkat dari BAST penyerahan?"}
            </DialogTitle>
            <DialogDescription>
                {#if item}
                    {item.nama} ·
                    <span class="font-mono break-all">{item.kode ?? "-"}</span>
                    · BAST
                    <span class="font-mono break-all">{bast.nomor_bast}</span>
                {/if}
            </DialogDescription>
        </DialogHeader>

        {#if item}
            <Form
                {...BastPerangkatController.destroy.form({
                    bast: bast.id,
                    stay: item.id,
                })}
                class="grid gap-4"
                options={{ preserveScroll: true }}
                onSuccess={() => (open = false)}
            >
                {#snippet children({ errors, processing })}
                    {#if errors.hapus_perangkat}
                        <Alert variant="destructive">
                            <AlertDescription
                                class="text-destructive whitespace-pre-line"
                            >
                                {errors.hapus_perangkat}
                            </AlertDescription>
                        </Alert>
                    {/if}

                    <div
                        class="bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/70 p-3 rounded-xl"
                    >
                        <ul class="list-disc space-y-2 pl-5 text-sm">
                            {#if penarikan}
                                <li>
                                    Perangkat tetap terpasang di perangkat
                                    daerah, seperti sebelum ditarik.
                                </li>
                            {:else}
                                <li>
                                    Perangkat kembali ke gudang dengan kondisi
                                    yang sekarang.
                                </li>
                            {/if}
                            {#if bast.jumlah <= 1}
                                <li>
                                    Ini perangkat terakhir, jadi BAST ini ikut
                                    dihapus.
                                </li>
                            {/if}
                            {#if bast.ada_berkas}
                                <li>
                                    Dokumen yang sudah diunggah dihapus karena
                                    daftar perangkat berubah.
                                </li>
                            {/if}
                            <li>Tindakan ini tidak dapat dibatalkan.</li>
                        </ul>
                    </div>

                    <div class="grid gap-2">
                        <Label for="item-hapus-alasan">
                            Alasan
                            <span class="text-destructive">*</span>
                        </Label>
                        <Textarea
                            id="item-hapus-alasan"
                            name="catatan"
                            maxlength={1000}
                            rows={3}
                            placeholder="Mis. salah memilih perangkat"
                            required
                        />
                        <InputError message={errors.catatan} />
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
                            variant="destructive"
                            disabled={processing}
                            data-test="bast-item-hapus-submit-button"
                        >
                            {#if processing}<Spinner class="size-4" />{/if}
                            Hapus Perangkat
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>
