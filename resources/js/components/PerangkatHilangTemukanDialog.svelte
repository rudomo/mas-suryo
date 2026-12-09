<script lang="ts">
    import { Form } from "@inertiajs/svelte";
    import { untrack } from "svelte";
    import PerangkatHilangController from "@/actions/App/Http/Controllers/Log/PerangkatHilangController";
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

    type Item = {
        id: number;
        barang_nama: string;
        barang_kode: string | null;
        hilang_di: string;
        hilang_di_nama: string | null;
        tanggal_hilang: string;
        lokasi: string | null;
        nomor_surat: string | null;
        kondisi_sebelum_id: number;
    };
    type KondisiOption = { id: number; kondisi: string };

    let {
        open = $bindable(false),
        row,
        kondisiOptions,
    }: {
        open?: boolean;
        row: Item | null;
        kondisiOptions: KondisiOption[];
    } = $props();

    /** Today as YYYY-MM-DD in the browser's local time zone. */
    function todayLocal(): string {
        const d = new Date();
        const pad = (n: number) => String(n).padStart(2, "0");

        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    }

    let tanggal = $state(todayLocal());
    let kondisi = $state("");

    // Every time the dialog opens: today's date, and the kondisi before the loss preselected.
    $effect(() => {
        if (open && row) {
            const awal = String(row.kondisi_sebelum_id);

            untrack(() => {
                tanggal = todayLocal();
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
            <DialogTitle>Tandai Ditemukan</DialogTitle>
            <DialogDescription>
                {#if row}
                    {row.barang_nama}
                    {#if row.barang_kode}
                        ·
                        <span class="font-mono break-all">
                            {row.barang_kode}
                        </span>
                    {/if}
                {:else}
                    Tandai perangkat yang hilang sebagai ditemukan.
                {/if}
            </DialogDescription>
        </DialogHeader>

        {#if row}
            {@const r = row}
            {#key r.id}
                <Form
                    {...PerangkatHilangController.ditemukan.form(r.id)}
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
                                        Perangkat dikembalikan ke gudang dengan
                                        kondisi yang Anda pilih. Catatan
                                        kehilangannya tetap tersimpan sebagai
                                        riwayat.
                                    </p>
                                    {#if r.nomor_surat}
                                        <p>
                                            Surat
                                            <span class="font-mono break-all">
                                                {r.nomor_surat}
                                            </span>
                                            menjadi Kadaluarsa bila semua perangkatnya
                                            sudah ditemukan.
                                        </p>
                                    {/if}
                                    <p>
                                        Tindakan ini tidak dapat dibatalkan.
                                        Jika salah menandai, laporkan perangkat
                                        hilang lagi.
                                    </p>
                                </AlertDescription>
                            </Alert>

                            <div class="grid content-start gap-2">
                                <Label for="log-temukan-tanggal">
                                    Tanggal Ditemukan
                                    <span class="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="log-temukan-tanggal"
                                    name="tanggal"
                                    type="date"
                                    bind:value={tanggal}
                                    min={r.tanggal_hilang}
                                    max={todayLocal()}
                                    required
                                />
                                <InputError message={errors.tanggal} />
                            </div>

                            <div class="grid content-start gap-2">
                                <Label for="log-temukan-kondisi">
                                    Kondisi saat ditemukan
                                    <span class="text-destructive">*</span>
                                </Label>
                                <SearchableSelect
                                    id="log-temukan-kondisi"
                                    name="kondisi_id"
                                    bind:value={kondisi}
                                    options={opsi}
                                    placeholder="Pilih kondisi…"
                                    required
                                />
                                <InputError message={errors.kondisi_id} />
                            </div>

                            <div class="grid gap-2">
                                <Label for="log-temukan-catatan">
                                    Catatan
                                    <span class="text-destructive">*</span>
                                </Label>
                                <Textarea
                                    id="log-temukan-catatan"
                                    name="catatan"
                                    maxlength={1000}
                                    rows={3}
                                    placeholder="Mis. ditemukan di ruang arsip lantai 2"
                                    required
                                />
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
                                data-test="log-temukan-submit-button"
                            >
                                {#if processing}<Spinner class="size-4" />{/if}
                                Tandai Ditemukan
                            </Button>
                        </DialogFooter>
                    {/snippet}
                </Form>
            {/key}
        {/if}
    </DialogContent>
</Dialog>
