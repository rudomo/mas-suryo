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
        bast: { id: number; nomor_bast: string } | null;
        /** On the detail page the BAST is gone after deleting, so the server goes to the list. */
        dariDetail?: boolean;
    } = $props();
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
                Semua perangkat di BAST ini dikembalikan ke gudang. Nomor BAST tidak
                dipakai ulang dan tindakan ini tidak dapat dibatalkan.
            </DialogDescription>
        </DialogHeader>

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
