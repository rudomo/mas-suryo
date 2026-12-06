<script lang="ts">
    import BastFileController from "@/actions/App/Http/Controllers/Distribusi/BastFileController";
    import { Button } from "@/components/ui/button";
    import { formatUkuran } from "@/lib/ukuran";

    type FileLog = {
        id: number;
        file_nama: string | null;
        file_mime: string | null;
        file_ukuran: number | null;
        alasan: string;
        oleh: string | null;
        pada: string;
    };

    let {
        bastId,
        logs,
    }: {
        bastId: number;
        logs: FileLog[];
    } = $props();

    const dateTimeFormat = new Intl.DateTimeFormat("id-ID", {
        dateStyle: "medium",
        timeStyle: "short",
    });
</script>

<div class="rounded-2xl border bg-card p-4 shadow-xs">
    <h2
        class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
    >
        Riwayat File
    </h2>
    <p class="mt-1 text-sm text-muted-foreground">
        Berkas lama yang diganti setelah BAST selesai. Hanya terlihat oleh
        admin.
    </p>

    <ul class="mt-3 grid gap-3">
        {#each logs as log (log.id)}
            <li class="rounded-xl border p-3">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium break-all">
                            {log.file_nama || "-"}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {formatUkuran(log.file_ukuran)} · diganti
                            {dateTimeFormat.format(new Date(log.pada))} oleh
                            {log.oleh ?? "-"}
                        </p>
                    </div>
                    <Button
                        href={BastFileController.lama.url({
                            bast: bastId,
                            log: log.id,
                        })}
                        variant="outline"
                        size="sm"
                    >
                        Unduh
                    </Button>
                </div>
                <p class="mt-2 text-sm whitespace-pre-line">
                    <span class="text-muted-foreground">Alasan:</span>
                    {log.alasan}
                </p>
            </li>
        {/each}
    </ul>
</div>
