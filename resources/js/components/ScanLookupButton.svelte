<script lang="ts">
    import { Link } from "@inertiajs/svelte";
    import ScanLine from "@lucide/svelte/icons/scan-line";
    import Search from "@lucide/svelte/icons/search";
    import QrScannerDialog from "@/components/QrScannerDialog.svelte";
    import { Alert, AlertDescription } from "@/components/ui/alert";
    import { Badge } from "@/components/ui/badge";
    import { Button, buttonVariants } from "@/components/ui/button";
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogHeader,
        DialogTitle,
    } from "@/components/ui/dialog";
    import { Input } from "@/components/ui/input";
    import { Spinner } from "@/components/ui/spinner";
    import { isValidSerial } from "@/lib/kodeScan";
    import { lookup } from "@/routes/scan";

    type Hasil = {
        status: keyof typeof STATUS;
        kode: string;
        item: {
            nama: string;
            kode: string | null;
            serial: string | null;
            kategori: string | null;
            kondisi: string | null;
        } | null;
        rows: { label: string; value: string }[];
        links: { label: string; url: string }[];
    };

    const STATUS = {
        terpasang: "Terpasang",
        gudang: "Di Gudang",
        hilang: "Hilang",
        rusak_total: "Rusak Total",
        dihapus: "Dihapus",
        habis_pakai: "Barang Habis Pakai",
        tidak_ditemukan: "Tidak ditemukan",
    };

    let open = $state(false);
    let scanOpen = $state(false);
    let kode = $state("");
    let hasil = $state<Hasil | null>(null);
    let loading = $state(false);
    let error = $state<string | null>(null);
    let loadToken = 0;

    function mulai() {
        loadToken++;
        kode = "";
        hasil = null;
        error = null;
        loading = false;
        open = true;
        scanOpen = true;
    }

    async function cari(nilai: string) {
        const q = nilai.trim();

        if (q === "") {
            return;
        }

        const token = ++loadToken;
        kode = q;
        hasil = null;
        error = null;
        loading = true;

        try {
            const res = await fetch(lookup({ query: { kode: q } }).url, {
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
                credentials: "same-origin",
            });
            const body = await res.json().catch(() => null);

            if (token !== loadToken) {
                return;
            }

            if (!res.ok || !body) {
                error = body?.message ?? "Data tidak dapat dimuat.";

                return;
            }

            hasil = body as Hasil;
        } catch {
            if (token === loadToken) {
                error = "Data tidak dapat dimuat. Periksa koneksi.";
            }
        } finally {
            if (token === loadToken) {
                loading = false;
            }
        }
    }

    function submit(event: SubmitEvent) {
        event.preventDefault();
        void cari(kode);
    }
</script>

<Button
    type="button"
    variant="ghost"
    size="icon"
    aria-label="Cek barang dengan QR"
    title="Cek barang dengan QR"
    onclick={mulai}
>
    <ScanLine class="size-5" />
</Button>

<Dialog bind:open>
    <DialogContent
        class="max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)] sm:max-w-md"
    >
        <DialogHeader>
            <DialogTitle>Cek Barang</DialogTitle>
            <DialogDescription>
                Pindai QR, atau ketik kode / serial number.
            </DialogDescription>
        </DialogHeader>

        <div class="-m-1 min-h-0 space-y-4 overflow-y-auto p-1">
            <form class="flex gap-2" onsubmit={submit}>
                <Input
                    bind:value={kode}
                    maxlength={100}
                    aria-label="Kode atau serial number"
                    placeholder="Kode / serial number"
                    class="font-mono"
                />
                <Button
                    type="submit"
                    variant="outline"
                    size="icon"
                    aria-label="Cari"
                    class="size-10"
                >
                    <Search />
                </Button>
                <Button
                    type="button"
                    size="icon"
                    aria-label="Pindai lagi"
                    class="size-10"
                    title="Pindai lagi"
                    onclick={() => (scanOpen = true)}
                >
                    <ScanLine />
                </Button>
            </form>

            <div aria-live="polite">
                {#if loading}
                    <div class="flex justify-center py-6">
                        <Spinner />
                    </div>
                {:else if error}
                    <Alert variant="destructive">
                        <AlertDescription class="col-start-2">
                            {error}
                        </AlertDescription>
                    </Alert>
                {:else if hasil}
                    <div class="space-y-3 rounded-2xl border bg-card p-3.5">
                        <Badge
                            variant={hasil.status === "hilang" ||
                            hasil.status === "rusak_total" ||
                            hasil.status === "dihapus"
                                ? "destructive"
                                : "secondary"}
                        >
                            {STATUS[hasil.status]}
                        </Badge>

                        {#if hasil.item}
                            <div class="[overflow-wrap:anywhere]">
                                <p class="font-semibold">{hasil.item.nama}</p>
                                <p class="text-xs text-muted-foreground">
                                    {[
                                        hasil.item.kategori,
                                        hasil.item.kode,
                                        hasil.item.serial &&
                                            `SN ${hasil.item.serial}`,
                                        hasil.item.kondisi,
                                    ]
                                        .filter(Boolean)
                                        .join(" · ")}
                                </p>
                            </div>
                        {:else}
                            <p class="text-sm [overflow-wrap:anywhere]">
                                Tidak ada barang dengan kode atau serial number
                                <span class="font-mono">{hasil.kode}</span>.
                            </p>
                        {/if}

                        {#if hasil.rows.length > 0}
                            <dl class="grid gap-2.5 border-t pt-3 text-sm">
                                {#each hasil.rows as row (row.label)}
                                    <div>
                                        <dt
                                            class="text-xs text-muted-foreground"
                                        >
                                            {row.label}
                                        </dt>
                                        <dd class="[overflow-wrap:anywhere]">
                                            {row.value}
                                        </dd>
                                    </div>
                                {/each}
                            </dl>
                        {/if}

                        {#if hasil.links.length > 0}
                            <div class="flex flex-wrap gap-2">
                                {#each hasil.links as link (link.url)}
                                    <Link
                                        href={link.url}
                                        class={buttonVariants({
                                            variant: "outline",
                                            size: "sm",
                                        })}
                                        onclick={() => (open = false)}
                                    >
                                        {link.label}
                                    </Link>
                                {/each}
                            </div>
                        {/if}
                    </div>
                {/if}
            </div>
        </div>
    </DialogContent>
</Dialog>

<QrScannerDialog
    bind:open={scanOpen}
    onscan={cari}
    validate={isValidSerial}
    rejectedText="QR terdeteksi, tetapi isinya tidak dapat dipakai untuk mencari."
/>
