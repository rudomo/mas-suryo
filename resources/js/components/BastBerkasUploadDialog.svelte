<script lang="ts">
    import { router } from "@inertiajs/svelte";
    import BastFileController from "@/actions/App/Http/Controllers/Distribusi/BastFileController";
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
    import { can } from "@/lib/can";
    import { formatUkuran, getExtension } from "@/lib/ukuran";
    import { index as terpasangIndex } from "@/routes/distribusi/terpasang";

    type BukanBaik = {
        barang_id: number;
        nama: string;
        serial: string | null;
        kode: string | null;
        kondisi: string | null;
    };

    let {
        open = $bindable(false),
        bast,
    }: {
        open?: boolean;
        bast: {
            id: number;
            nomor_bast: string;
            status: "draft" | "terunggah" | "selesai" | "kadaluarsa";
            bukan_baik: BukanBaik[];
            file: object | null;
        };
    } = $props();

    const MAKS_BYTE = 5 * 1024 * 1024;
    const TIPE_BOLEH = ["application/pdf", "image/jpeg", "image/png"];

    let file = $state<File | null>(null);
    let alasan = $state("");
    let errors = $state<Record<string, string>>({});
    let galatLokal = $state<string | null>(null);
    let processing = $state(false);

    // After finishing, the file can only be replaced (with a reason; the old one goes to the log).
    const sudahSelesai = $derived(
        bast.status === "selesai" || bast.status === "kadaluarsa",
    );
    const bisaSelesaikan = $derived(!sudahSelesai && can("bast.close"));
    const diblokir = $derived(bast.bukan_baik.length > 0);
    const judul = $derived(
        sudahSelesai || bast.file ? "Ganti berkas BAST" : "Unggah berkas BAST",
    );

    $effect(() => {
        if (!open) {
            file = null;
            alasan = "";
            errors = {};
            galatLokal = null;
        }
    });

    function pilihBerkas(event: Event) {
        const input = event.currentTarget as HTMLInputElement;
        const dipilih = input.files?.[0] ?? null;

        galatLokal = null;
        errors = {};

        if (dipilih && dipilih.size > MAKS_BYTE) {
            galatLokal = "Ukuran berkas maksimal 5 MB.";
        } else if (
            dipilih &&
            !TIPE_BOLEH.includes(dipilih.type) &&
            !/\.(pdf|jpe?g|png)$/i.test(dipilih.name)
        ) {
            galatLokal = "Berkas harus berformat PDF, JPG, atau PNG.";
        }

        if (galatLokal) {
            input.value = "";
            file = null;

            return;
        }

        file = dipilih;
    }

    function kirim(selesai: boolean) {
        if (!file) {
            galatLokal = "Pilih berkas BAST yang sudah ditandatangani.";

            return;
        }

        if (sudahSelesai && alasan.trim() === "") {
            errors = { alasan: "Alasan penggantian berkas wajib diisi." };

            return;
        }

        const data: Record<string, File | boolean | string> = {
            file,
            selesai,
        };

        if (sudahSelesai) {
            data.alasan = alasan.trim();
        }

        router.post(BastFileController.store.url(bast.id), data, {
            forceFormData: true,
            preserveScroll: true,
            onStart: () => {
                processing = true;
                errors = {};
            },
            onSuccess: () => {
                open = false;
            },
            onError: (galat) => {
                errors = galat as Record<string, string>;
            },
            onFinish: () => {
                processing = false;
            },
        });
    }

    function lihatPerangkat() {
        open = false;
        router.visit(terpasangIndex({ query: { bast: bast.id } }).url);
    }
</script>

{#snippet daftarBukanBaik()}
    <ul class="mt-2 list-disc space-y-0.5 pl-5">
        {#each bast.bukan_baik as p (p.barang_id)}
            <li class="[overflow-wrap:anywhere]">
                {p.nama}
                {#if p.kode || p.serial}
                    <span class="font-mono text-xs">
                        ({p.kode || p.serial})
                    </span>
                {/if}
                : {p.kondisi ?? "-"}
            </li>
        {/each}
    </ul>
{/snippet}

<Dialog bind:open>
    <DialogContent
        class="max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)] sm:max-w-lg"
    >
        <DialogHeader>
            <DialogTitle>{judul}</DialogTitle>
            <DialogDescription>
                <span class="font-mono font-medium break-all">
                    {bast.nomor_bast}
                </span>
            </DialogDescription>
        </DialogHeader>

        <form
            class="flex min-h-0 flex-col gap-4"
            onsubmit={(event) => {
                event.preventDefault();
                kirim(false);
            }}
        >
            <div class="-m-1 min-h-0 flex-1 space-y-4 overflow-y-auto p-1">
                {#if sudahSelesai}
                    <Alert>
                        <AlertDescription>
                            BAST ini sudah selesai. Berkas lama tetap disimpan
                            di log dan hanya dapat dilihat oleh admin.
                        </AlertDescription>
                    </Alert>
                {:else if bast.file}
                    <Alert>
                        <AlertDescription>
                            Berkas yang sudah diunggah akan dihapus dan diganti
                            dengan berkas baru.
                        </AlertDescription>
                    </Alert>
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
                    <Label for="bast-berkas">Berkas bertanda tangan</Label>
                    <input
                        id="bast-berkas"
                        type="file"
                        accept="application/pdf,image/jpeg,image/png"
                        class="h-auto w-full min-w-0 rounded-lg border border-input bg-transparent px-2.5 py-1.5 text-sm shadow-xs outline-none file:mr-3 file:border-0 file:bg-transparent file:text-sm file:font-medium focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                        onchange={pilihBerkas}
                    />

                    {#if file}
                        <p class="text-xs text-muted-foreground">
                            File {getExtension(file.name)} •
                            {formatUkuran(file.size)}
                        </p>
                    {:else}
                        <p class="text-xs text-muted-foreground">
                            File PDF, JPG, atau PNG, maksimal 5 MB
                        </p>
                    {/if}

                    {#if galatLokal}
                        <p class="text-sm text-destructive">{galatLokal}</p>
                    {/if}
                    <InputError message={errors.file} />
                </div>

                {#if sudahSelesai}
                    <div class="grid gap-2">
                        <Label for="bast-berkas-alasan">
                            Alasan penggantian
                        </Label>
                        <Textarea
                            id="bast-berkas-alasan"
                            bind:value={alasan}
                            maxlength={1000}
                            rows={3}
                            placeholder="Mis. salah memilih berkas"
                        />
                        <InputError message={errors.alasan} />
                    </div>
                {/if}
            </div>
            {#if errors.bast_blokir}
                <Alert variant="destructive">
                    <AlertDescription
                        class="text-destructive whitespace-pre-line"
                    >
                        {errors.bast_blokir}
                    </AlertDescription>
                    <Button
                        type="button"
                        variant="outline"
                        class="col-start-2 mt-3 justify-self-end"
                        onclick={lihatPerangkat}
                    >
                        Lihat Perangkat
                    </Button>
                </Alert>
            {/if}
            {#if bisaSelesaikan && diblokir}
                <Alert>
                    <AlertDescription>
                        Berkas tetap bisa diunggah, tetapi BAST belum dapat
                        diselesaikan sampai semua perangkat berkondisi Baik.
                        Perangkat yang belum Baik:
                        {@render daftarBukanBaik()}
                    </AlertDescription>
                    <Button
                        type="button"
                        variant="outline"
                        class="col-start-2 mt-3 justify-self-end"
                        onclick={lihatPerangkat}
                    >
                        Lihat Perangkat
                    </Button>
                </Alert>
            {/if}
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
                    variant={bisaSelesaikan ? "outline" : "default"}
                    disabled={processing}
                    data-test="bast-berkas-upload-button"
                >
                    {#if processing}<Spinner class="size-4" />{/if}
                    Upload
                </Button>
                {#if bisaSelesaikan}
                    <Button
                        type="button"
                        disabled={processing || diblokir}
                        onclick={() => kirim(true)}
                        data-test="bast-berkas-upload-selesai-button"
                    >
                        Upload dan Selesai
                    </Button>
                {/if}
            </DialogFooter>
        </form>
    </DialogContent>
</Dialog>
