<script lang="ts">
    import { Form } from "@inertiajs/svelte";
    import { untrack } from "svelte";
    import PerangkatController from "@/actions/App/Http/Controllers/Gudang/PerangkatController";
    import InputError from "@/components/InputError.svelte";
    import KondisiBadge from "@/components/KondisiBadge.svelte";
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
        nama: string;
        kode: string;
        kondisi_nama: string;
        lokasi: string | null;
    };

    let {
        open = $bindable(false),
        barang,
    }: {
        open?: boolean;
        barang: Item | null;
    } = $props();

    /** Today as YYYY-MM-DD in the browser's local time zone. */
    function todayLocal(): string {
        const d = new Date();
        const pad = (n: number) => String(n).padStart(2, "0");

        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    }

    let tanggal = $state(todayLocal());

    // Every time the dialog opens, start with today's date.
    $effect(() => {
        if (open && barang) {
            untrack(() => {
                tanggal = todayLocal();
            });
        }
    });
</script>

<Dialog bind:open>
    <DialogContent
        class="max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)] sm:max-w-lg"
    >
        <DialogHeader>
            <DialogTitle>Laporkan Perangkat Hilang</DialogTitle>
            <DialogDescription>
                Perangkat hilang dari gudang tanpa surat kehilangan.
            </DialogDescription>
        </DialogHeader>

        {#if barang}
            {@const b = barang}
            {#key b.id}
                <Form
                    {...PerangkatController.hilang.form(b.id)}
                    class="flex min-h-0 flex-col gap-4"
                    options={{ preserveScroll: true }}
                    onSuccess={() => (open = false)}
                >
                    {#snippet children({ errors, processing })}
                        <!-- Only this body scrolls; the header above and the footer below stay put. -->
                        <div
                            class="-m-1 min-h-0 flex-1 space-y-4 overflow-y-auto p-1"
                        >
                            {#if errors.hilang}
                                <Alert variant="destructive">
                                    <AlertDescription
                                        class="text-destructive whitespace-pre-line"
                                    >
                                        {errors.hilang}
                                    </AlertDescription>
                                </Alert>
                            {/if}

                            <dl
                                class="grid gap-2.5 rounded-lg border p-3 text-sm"
                            >
                                <div class="flex flex-col gap-0.5">
                                    <dt class="text-xs text-muted-foreground">
                                        Perangkat
                                    </dt>
                                    <dd class="font-medium">{b.nama}</dd>
                                </div>
                                <div class="flex flex-col gap-0.5">
                                    <dt class="text-xs text-muted-foreground">
                                        Kode Barang
                                    </dt>
                                    <dd class="font-mono font-medium break-all">
                                        {b.kode}
                                    </dd>
                                </div>
                                <div class="flex flex-col gap-1">
                                    <dt class="text-xs text-muted-foreground">
                                        Kondisi
                                    </dt>
                                    <dd>
                                        <KondisiBadge nama={b.kondisi_nama} />
                                    </dd>
                                </div>
                                <div class="flex flex-col gap-0.5">
                                    <dt class="text-xs text-muted-foreground">
                                        Lokasi
                                    </dt>
                                    <dd class="font-medium">
                                        {b.lokasi ?? "-"}
                                    </dd>
                                </div>
                            </dl>

                            <div class="grid gap-2">
                                <Label for="gudang-hilang-tanggal">
                                    Tanggal Kehilangan
                                    <span class="text-destructive">*</span>
                                </Label>
                                <Input
                                    id="gudang-hilang-tanggal"
                                    name="tanggal_hilang"
                                    type="date"
                                    bind:value={tanggal}
                                    max={todayLocal()}
                                    required
                                />
                                <InputError message={errors.tanggal_hilang} />
                            </div>

                            <div class="grid gap-2">
                                <Label for="gudang-hilang-kronologi">
                                    Kronologi
                                </Label>
                                <Textarea
                                    id="gudang-hilang-kronologi"
                                    name="kronologi"
                                    maxlength={1000}
                                    rows={3}
                                    placeholder="Opsional. Mis. tidak ditemukan saat stok opname"
                                />
                                <InputError message={errors.kronologi} />
                            </div>

                            <Alert>
                                <AlertDescription>
                                    Perangkat akan hilang dari daftar ini dan
                                    masuk ke Log Barang Hilang. Setelah dicatat,
                                    datanya terkunci dan hanya admin yang dapat
                                    menandainya ditemukan.
                                </AlertDescription>
                            </Alert>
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
                                disabled={processing || tanggal === ""}
                                data-test="gudang-hilang-submit-button"
                            >
                                {#if processing}<Spinner class="size-4" />{/if}
                                Laporkan Hilang
                            </Button>
                        </DialogFooter>
                    {/snippet}
                </Form>
            {/key}
        {/if}
    </DialogContent>
</Dialog>
