<script lang="ts">
    import { Form } from "@inertiajs/svelte";
    import BastFileController from "@/actions/App/Http/Controllers/Distribusi/BastFileController";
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

    let {
        open = $bindable(false),
        bast,
    }: {
        open?: boolean;
        bast: { id: number; nomor_bast: string | null };
    } = $props();
</script>

<Dialog bind:open>
    <DialogContent class="sm:max-w-md">
        <DialogHeader>
            <DialogTitle>Hapus berkas BAST?</DialogTitle>
            <DialogDescription>
                Berkas bertanda tangan pada
                <span class="font-mono font-medium break-all">
                    {bast.nomor_bast ?? "surat belum bernomor"}
                </span>
                dihapus dan BAST kembali menjadi draft. Berkas dihapus permanen,
                tidak masuk log.
            </DialogDescription>
        </DialogHeader>

        <Form
            {...BastFileController.destroy.form(bast.id)}
            class="grid gap-4"
            options={{ preserveScroll: true }}
            onSuccess={() => (open = false)}
        >
            {#snippet children({ errors, processing })}
                {#if errors.bast}
                    <Alert variant="destructive">
                        <AlertDescription
                            class="text-destructive whitespace-pre-line"
                        >
                            {errors.bast}
                        </AlertDescription>
                    </Alert>
                {/if}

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
                        data-test="bast-berkas-hapus-submit-button"
                    >
                        Hapus Berkas
                    </Button>
                </DialogFooter>
            {/snippet}
        </Form>
    </DialogContent>
</Dialog>
