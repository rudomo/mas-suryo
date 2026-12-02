<script module lang="ts">
    export const layout = {
        title: "Undangan PIC",
        description: "",
    };
</script>

<script lang="ts">
    import AppHead from "@/components/AppHead.svelte";

    let {
        hasil,
        perangkatDaerah,
    }: {
        hasil: "disetujui" | "dibatalkan";
        perangkatDaerah: string;
    } = $props();
</script>

<AppHead title="Undangan PIC" />

<div class="space-y-2 rounded-2xl border bg-card p-5 text-center shadow-xs">
    {#if hasil === "disetujui"}
        <p class="text-base font-semibold">Terima kasih</p>
        <p class="text-sm text-muted-foreground">
            Anda telah terdaftar sebagai PIC untuk
            <span class="font-medium text-foreground">{perangkatDaerah}</span>.
            Anda dapat menutup halaman ini.
        </p>
    {:else}
        <p class="text-base font-semibold">Undangan dibatalkan</p>
        <p class="text-sm text-muted-foreground">
            Undangan untuk
            <span class="font-medium text-foreground">{perangkatDaerah}</span>
            tidak dipakai. Hubungi teknisi jika Anda perlu diundang kembali.
        </p>
    {/if}
</div>
