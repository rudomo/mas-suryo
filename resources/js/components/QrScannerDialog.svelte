<script lang="ts">
    import { Button } from "@/components/ui/button";
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogHeader,
        DialogTitle,
    } from "@/components/ui/dialog";
    import { createQrDetector, isValidKode } from "@/lib/kodeScan";

    let {
        open = $bindable(false),
        onscan,
        title = "Pindai QR Kode",
        validate = isValidKode,
        rejectedText = "QR terdeteksi, tetapi bukan kode barang yang valid.",
    }: {
        open?: boolean;
        onscan: (kode: string) => void;
        title?: string;
        validate?: (value: string) => boolean;
        rejectedText?: string;
    } = $props();

    let video = $state<HTMLVideoElement | null>(null);
    let error = $state<string | null>(null);
    let rejected = $state(false);
    let starting = $state(false);

    let stream: MediaStream | null = null;
    let frame = 0;
    let session = 0;

    function stop() {
        session++;
        cancelAnimationFrame(frame);
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;

        if (video) {
            video.srcObject = null;
        }
    }

    function describeError(e: unknown): string {
        const name = e instanceof DOMException ? e.name : "";

        if (name === "NotAllowedError" || name === "SecurityError") {
            return "Izin kamera ditolak. Aktifkan izin kamera di pengaturan browser.";
        }

        if (name === "NotFoundError" || name === "OverconstrainedError") {
            return "Kamera tidak ditemukan pada perangkat ini.";
        }

        if (name === "NotReadableError") {
            return "Kamera sedang digunakan aplikasi lain.";
        }

        return "Kamera atau pemindai tidak dapat dimuat.";
    }

    function finish(kode: string) {
        navigator.vibrate?.(60);
        stop();
        open = false;
        onscan(kode);
    }

    function loop(
        detector: Awaited<ReturnType<typeof createQrDetector>>,
        current: number,
    ) {
        let last = 0;
        let busy = false;

        const step = async (now: number) => {
            if (current !== session) {
                return;
            }

            if (!busy && now - last > 120 && video && video.readyState >= 2) {
                busy = true;
                last = now;

                try {
                    const codes = await detector.detect(video);

                    if (current !== session) {
                        return;
                    }

                    for (const code of codes) {
                        const value = code.rawValue.trim();

                        if (validate(value)) {
                            finish(value);

                            return;
                        }

                        rejected = true;
                    }
                } catch {
                    // A single frame failed to decode: keep scanning.
                } finally {
                    busy = false;
                }
            }

            frame = requestAnimationFrame(step);
        };

        frame = requestAnimationFrame(step);
    }

    async function start() {
        const current = ++session;
        error = null;
        rejected = false;
        starting = true;

        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            error =
                "Kamera hanya dapat digunakan melalui HTTPS atau localhost.";
            starting = false;

            return;
        }

        try {
            const media = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: "environment" } },
                audio: false,
            });

            if (current !== session || !video) {
                media.getTracks().forEach((track) => track.stop());

                return;
            }

            stream = media;
            const detector = await createQrDetector();

            if (current !== session || !video) {
                return;
            }

            video.srcObject = media;
            await video.play();
            loop(detector, current);
        } catch (e) {
            if (current === session) {
                error = describeError(e);
            }
        } finally {
            if (current === session) {
                starting = false;
            }
        }
    }

    // Start when the dialog is open and the <video> exists; stop on close/unmount.
    $effect(() => {
        if (open && video) {
            void start();

            return stop;
        }
    });
</script>

<Dialog bind:open>
    <DialogContent class="sm:max-w-md">
        <DialogHeader>
            <DialogTitle>{title}</DialogTitle>
            <DialogDescription>
                Arahkan kamera ke QR pada stiker.
            </DialogDescription>
        </DialogHeader>

        <div class="relative aspect-square overflow-hidden rounded-xl bg-black">
            <video
                bind:this={video}
                class="size-full object-cover"
                playsinline
                muted
            ></video>

            {#if starting && !error}
                <div
                    class="absolute inset-0 grid place-items-center text-sm text-white/80"
                >
                    Membuka kamera…
                </div>
            {/if}
        </div>

        {#if error}
            <p class="text-sm text-destructive">{error}</p>
            <Button type="button" variant="outline" onclick={() => start()}>
                Coba lagi
            </Button>
        {:else if rejected}
            <p class="text-xs text-amber-600 dark:text-amber-400">
                {rejectedText}
            </p>
        {/if}
    </DialogContent>
</Dialog>
