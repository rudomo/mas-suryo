<script lang="ts">
    import { Form } from "@inertiajs/svelte";
    import { untrack } from "svelte";
    import PerangkatController from "@/actions/App/Http/Controllers/Gudang/PerangkatController";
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
    };
    type KondisiOption = { id: number; kondisi: string };

    let {
        open = $bindable(false),
        barang,
        kondisiOptions,
    }: {
        open?: boolean;
        barang: Item | null;
        kondisiOptions: KondisiOption[];
    } = $props();

    let kondisi = $state("");

    // Every time the dialog opens, start with nothing chosen.
    $effect(() => {
        if (open && barang) {
            untrack(() => {
                kondisi = "";
            });
        }
    });

    // Hilang belongs to the Hilang action; the current kondisi is not offered.
    const opsi = $derived(
        kondisiOptions
            .filter(
                (k) =>
                    k.kondisi !== "Hilang" &&
                    (barang === null || k.id !== barang.kondisi_id),
            )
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
            <DialogTitle>Ubah Kondisi</DialogTitle>
            <DialogDescription>
                {#if barang}
                    {barang.nama} ·
                    <span class="font-mono break-all">{barang.kode}</span>
                {:else}
                    Ubah kondisi perangkat di gudang.
                {/if}
            </DialogDescription>
        </DialogHeader>

        {#if barang}
            <Form
                {...PerangkatController.kondisi.form(barang.id)}
                class="flex min-h-0 flex-col gap-4"
                options={{ preserveScroll: true }}
                onSuccess={() => (open = false)}
            >
                {#snippet children({ errors, processing })}
                    <!-- Only this body scrolls; the header above and the footer below stay put. -->
                    <div
                        class="-m-1 min-h-0 flex-1 space-y-4 overflow-y-auto p-1"
                    >
                        {#if errors.kondisi}
                            <Alert variant="destructive">
                                <AlertDescription
                                    class="text-destructive whitespace-pre-line"
                                >
                                    {errors.kondisi}
                                </AlertDescription>
                            </Alert>
                        {/if}

                        <div class="grid content-start gap-2">
                            <span class="text-sm font-medium">
                                Kondisi saat ini
                            </span>
                            <div>
                                <KondisiBadge nama={barang.kondisi_nama} />
                            </div>
                        </div>

                        <div class="grid content-start gap-2">
                            <Label for="gudang-kondisi-baru">
                                Kondisi baru
                                <span class="text-destructive">*</span>
                            </Label>
                            <SearchableSelect
                                id="gudang-kondisi-baru"
                                name="kondisi_id"
                                bind:value={kondisi}
                                options={opsi}
                                placeholder="Pilih kondisi baru…"
                                required
                            />
                            <InputError message={errors.kondisi_id} />
                        </div>

                        <div class="grid gap-2">
                            <Label for="gudang-kondisi-catatan">
                                Catatan perubahan kondisi
                                <span class="text-destructive">*</span>
                            </Label>
                            <Textarea
                                id="gudang-kondisi-catatan"
                                name="catatan"
                                maxlength={1000}
                                rows={3}
                                placeholder="Mis. layar pecah saat dipindahkan"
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
                            data-test="gudang-kondisi-submit-button"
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
