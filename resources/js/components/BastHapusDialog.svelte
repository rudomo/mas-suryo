<script lang="ts">
    import { Form } from "@inertiajs/svelte";
    import BastController from "@/actions/App/Http/Controllers/Distribusi/BastController";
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
    import { Textarea } from "@/components/ui/textarea";

    let {
        open = $bindable(false),
        bast,
        dariDetail = false,
    }: {
        open?: boolean;
        bast: {
            id: number;
            nomor_bast: string;
            /** A BAST with an uploaded file loses the file when it is deleted. */
            ada_berkas?: boolean;
            /** Where the devices go depends on the type: gudang (penyerahan), back to the PD (penarikan), or back to their previous kondisi, still installed (kehilangan). */
            tipe?: "penyerahan" | "penarikan" | "kehilangan";
        } | null;
        /** On the detail page the BAST is gone after deleting, so the server goes to the list. */
        dariDetail?: boolean;
    } = $props();

    const adaBerkas = $derived(bast?.ada_berkas ?? false);
</script>

<Dialog bind:open>
    <DialogContent class="sm:max-w-md">
        <DialogHeader>
            <DialogTitle>Hapus draft BAST?</DialogTitle>
            <DialogDescription>
                {#if bast}
                    <span class="font-mono font-medium break-all">
                        {bast.nomor_bast}
                    </span>
                    akan dihapus.
                {/if}
            </DialogDescription>
        </DialogHeader>
        <div
            class="bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/70 p-3 rounded-xl"
        >
            <ul class="list-disc space-y-2 pl-5 text-sm">
                {#if bast?.tipe === "penarikan"}
                    <li>
                        Semua perangkat di BAST ini kembali terpasang di
                        perangkat daerah.
                    </li>
                {:else if bast?.tipe === "kehilangan"}
                    <li>
                        Semua perangkat di surat ini kembali ke kondisi sebelum
                        dilaporkan hilang dan tetap terpasang di perangkat
                        daerah.
                    </li>
                {:else}
                    <li>Semua perangkat di BAST ini dikembalikan ke gudang.</li>
                {/if}
                <li>Nomor BAST tidak dipakai ulang.</li>
                {#if adaBerkas}
                    <li>
                        Berkas yang sudah diunggah akan dihapus dari server.
                    </li>
                {/if}
                <li>Tindakan ini tidak dapat dibatalkan.</li>
            </ul>
        </div>
        {#if bast}
            <Form
                {...BastController.destroy.form(bast.id)}
                class="grid gap-4"
                options={{ preserveScroll: true }}
                onSuccess={() => (open = false)}
            >
                {#snippet children({ errors, processing })}
                    {#if dariDetail}
                        <input type="hidden" name="dari_detail" value="1" />
                    {/if}

                    {#if errors.bast}
                        <Alert variant="destructive">
                            <AlertDescription
                                class="text-destructive whitespace-pre-line"
                            >
                                {errors.bast}
                            </AlertDescription>
                        </Alert>
                    {/if}

                    <div class="grid gap-2">
                        <Label for="bast-hapus-alasan">Alasan (opsional)</Label>
                        <Textarea
                            id="bast-hapus-alasan"
                            name="catatan"
                            maxlength={1000}
                            rows={3}
                            placeholder="Mis. dibatalkan, salah input"
                        />
                        <p class="text-xs text-muted-foreground">
                            Alasan tersimpan di log.
                        </p>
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
                            data-test="bast-hapus-submit-button"
                        >
                            Hapus BAST
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>
