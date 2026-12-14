<script lang="ts">
    import { Form } from "@inertiajs/svelte";
    import PerangkatTerpasangController from "@/actions/App/Http/Controllers/Distribusi/PerangkatTerpasangController";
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

    type Item = {
        id: number;
        nama: string;
        kode: string;
        nomor_bast: string;
        jumlah_item_bast: number;
        bast_ada_berkas: boolean;
    };

    let {
        open = $bindable(false),
        stay,
    }: {
        open?: boolean;
        stay: Item | null;
    } = $props();
</script>

<Dialog bind:open>
    <DialogContent class="sm:max-w-md">
        <DialogHeader>
            <DialogTitle>Hapus perangkat dari BAST?</DialogTitle>
            <DialogDescription>
                {#if stay}
                    {stay.nama} ·
                    <span class="font-mono break-all">{stay.kode}</span>
                    akan dihapus dari draft BAST
                    <span class="font-mono break-all">{stay.nomor_bast}</span>
                    dan dikembalikan ke gudang. Kondisinya tetap seperti sekarang.
                    Tindakan ini tidak dapat dibatalkan.
                {/if}
            </DialogDescription>
        </DialogHeader>

        {#if stay}
            <Form
                {...PerangkatTerpasangController.destroy.form(stay.id)}
                class="grid gap-4"
                options={{ preserveScroll: true }}
                onSuccess={() => (open = false)}
            >
                {#snippet children({ errors, processing })}
                    {#if stay.jumlah_item_bast <= 1}
                        <Alert variant="destructive">
                            <AlertDescription class="text-destructive">
                                Ini perangkat terakhir pada BAST ini. Draft
                                BAST-nya akan ikut dihapus.
                            </AlertDescription>
                        </Alert>
                    {/if}

                    {#if stay.bast_ada_berkas}
                        <Alert>
                            <AlertDescription>
                                BAST ini sudah memiliki berkas bertanda tangan.
                                Menghapus perangkat mengubah daftar perangkat,
                                jadi berkas tersebut ikut dihapus dan harus
                                diunggah ulang.
                            </AlertDescription>
                        </Alert>
                    {/if}

                    {#if errors.terpasang}
                        <Alert variant="destructive">
                            <AlertDescription
                                class="text-destructive whitespace-pre-line"
                            >
                                {errors.terpasang}
                            </AlertDescription>
                        </Alert>
                    {/if}

                    <div class="grid gap-2">
                        <Label for="terpasang-hapus-alasan">
                            Alasan
                            <span class="text-destructive">*</span>
                        </Label>
                        <Textarea
                            id="terpasang-hapus-alasan"
                            name="catatan"
                            maxlength={1000}
                            rows={3}
                            placeholder="Mis. rusak saat pemasangan, salah input"
                            required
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
                            data-test="terpasang-hapus-submit-button"
                        >
                            Hapus Perangkat
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        {/if}
    </DialogContent>
</Dialog>
