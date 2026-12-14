<script lang="ts">
    import { router } from "@inertiajs/svelte";
    import SvgQR from "@svelte-put/qr/svg/QR.svelte";
    import { onMount } from "svelte";
    import { toast } from "svelte-sonner";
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
    import {
        canShareImages,
        copyText,
        downloadBlob,
        svgToPngBlob,
    } from "@/lib/qrImage";

    type InviteFlash = {
        url: string;
        perangkat_daerah_nama: string | null;
        valid_until: string;
    };

    let open = $state(false);
    let invite = $state<InviteFlash | null>(null);
    let copied = $state(false);
    let busy = $state(false);
    let canShare = $state(false);
    let qrBox = $state<HTMLDivElement>();

    // The controller flashes the plain link once (only its hash is stored); show it right away.
    onMount(() => {
        canShare = canShareImages();

        return router.on("flash", (event) => {
            const data = (event as CustomEvent).detail?.flash?.invite as
                | InviteFlash
                | undefined;

            if (!data) {
                return;
            }

            invite = data;
            copied = false;
            open = true;
        });
    });

    const dateFormat = new Intl.DateTimeFormat("id-ID", {
        dateStyle: "long",
        timeStyle: "short",
    });

    function slug(text: string): string {
        return (
            text
                .toLowerCase()
                .normalize("NFKD")
                .replace(/[^a-z0-9]+/g, "-")
                .replace(/^-+|-+$/g, "")
                .slice(0, 40) || "pic"
        );
    }

    const fileName = $derived(
        `undangan-pic-${slug(invite?.perangkat_daerah_nama ?? "")}.png`,
    );

    async function copyLink() {
        if (!invite) {
            return;
        }

        const ok = await copyText(
            invite.url,
            document.getElementById("invite-link") as HTMLInputElement | null,
        );

        if (ok) {
            copied = true;
            toast.success("Link disalin.");
            setTimeout(() => (copied = false), 2000);
        } else {
            toast.error("Gagal menyalin. Pilih link lalu salin manual.");
        }
    }

    async function makePng(): Promise<Blob | null> {
        const svg = qrBox?.querySelector("svg");

        if (!svg) {
            toast.error("QR belum siap.");

            return null;
        }

        try {
            return await svgToPngBlob(svg as SVGSVGElement);
        } catch (error) {
            toast.error(
                error instanceof Error ? error.message : "Gagal membuat gambar QR.",
            );

            return null;
        }
    }

    async function saveImage() {
        busy = true;
        const blob = await makePng();
        busy = false;

        if (blob) {
            downloadBlob(blob, fileName);
        }
    }

    async function shareImage() {
        busy = true;
        const blob = await makePng();
        busy = false;

        if (!blob || !invite) {
            return;
        }

        const file = new File([blob], fileName, { type: "image/png" });

        try {
            await navigator.share({
                files: [file],
                title: "Undangan PIC",
                text: `Undangan PIC untuk ${invite.perangkat_daerah_nama ?? "perangkat daerah"}`,
            });
        } catch {
            // the person closed the share sheet
        }
    }
</script>

<Dialog bind:open>
    <DialogContent class="sm:max-w-md">
        <DialogHeader>
            <DialogTitle>Link undangan PIC</DialogTitle>
            <DialogDescription>
                {invite?.perangkat_daerah_nama ?? ""}
            </DialogDescription>
        </DialogHeader>

        {#if invite}
            <div class="space-y-4">
                <div
                    bind:this={qrBox}
                    class="mx-auto size-56 rounded-xl border bg-white p-3"
                >
                    <SvgQR
                        data={invite.url}
                        correction="M"
                        moduleFill="#000"
                        anchorOuterFill="#000"
                        anchorInnerFill="#000"
                        class="size-full"
                        style="shape-rendering:crispEdges;"
                    />
                </div>

                <p class="text-center text-sm text-muted-foreground">
                    Berlaku hingga
                    <span class="font-medium text-foreground">
                        {dateFormat.format(new Date(invite.valid_until))}
                    </span>
                </p>

                <div class="flex gap-2">
                    <Input
                        id="invite-link"
                        readonly
                        value={invite.url}
                        class="font-mono text-xs"
                        onfocus={(e) => e.currentTarget.select()}
                    />
                    <Button type="button" onclick={copyLink} class="shrink-0">
                        {copied ? "Tersalin" : "Salin link"}
                    </Button>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        class="flex-1"
                        disabled={busy}
                        onclick={saveImage}
                    >
                        Simpan gambar
                    </Button>
                    {#if canShare}
                        <Button
                            type="button"
                            variant="outline"
                            class="flex-1"
                            disabled={busy}
                            onclick={shareImage}
                        >
                            Bagikan
                        </Button>
                    {/if}
                </div>

                <p
                    class="rounded-lg border border-amber-500/30 bg-amber-500/10 p-3 text-xs leading-relaxed"
                >
                    Link hanya ditampilkan sekali. Setelah dialog ini ditutup,
                    link tidak dapat dilihat lagi. Jika perlu, gunakan
                    <span class="font-medium">Terbitkan ulang</span> di Data
                    Undangan PIC (link lama tidak berlaku lagi).
                </p>
            </div>
        {/if}

        <DialogFooter>
            <Button type="button" variant="outline" onclick={() => (open = false)}>
                Tutup
            </Button>
        </DialogFooter>
    </DialogContent>
</Dialog>