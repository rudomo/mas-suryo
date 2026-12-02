<script lang="ts">
    import AppHead from "@/components/AppHead.svelte";

    type Pic = {
        id: number;
        perangkat_daerah_nama: string | null;
        jabatan: string | null;
        unit: string | null;
        telp: string | null;
    };

    let {
        akun,
        pics,
    }: {
        akun: {
            name: string;
            email: string;
            nip: string | null;
            jabatan: string | null;
        };
        pics: Pic[];
    } = $props();
</script>

<AppHead title="BAST Saya" />

<div class="space-y-5">
    <section class="rounded-2xl border bg-card p-4 shadow-xs">
        <h1 class="text-lg font-semibold">{akun.name}</h1>
        <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
            <div class="flex flex-col gap-0.5">
                <dt class="text-xs text-muted-foreground">NIP</dt>
                <dd class="font-mono font-medium">{akun.nip ?? "-"}</dd>
            </div>
            <div class="flex flex-col gap-0.5">
                <dt class="text-xs text-muted-foreground">Jabatan</dt>
                <dd class="font-medium">{akun.jabatan ?? "-"}</dd>
            </div>
            <div class="flex flex-col gap-0.5 sm:col-span-2">
                <dt class="text-xs text-muted-foreground">Email</dt>
                <dd class="font-medium break-all">{akun.email}</dd>
            </div>
        </dl>
    </section>

    <section class="space-y-2">
        <h2 class="text-sm font-semibold">Penanggung jawab perangkat di</h2>
        {#each pics as pic (pic.id)}
            <div class="rounded-2xl border bg-card p-3.5 text-sm shadow-xs">
                <p class="leading-snug font-semibold">
                    {pic.perangkat_daerah_nama ?? "-"}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    {pic.jabatan ?? "-"}{pic.unit ? ` · ${pic.unit}` : ""}
                </p>
                {#if pic.telp}
                    <p class="mt-1 font-mono text-xs">{pic.telp}</p>
                {/if}
            </div>
        {:else}
            <p
                class="rounded-2xl border bg-card p-4 text-center text-sm text-muted-foreground shadow-xs"
            >
                Anda belum terdaftar sebagai PIC di perangkat daerah mana pun.
            </p>
        {/each}
    </section>

    <section class="space-y-2">
        <h2 class="text-sm font-semibold">BAST</h2>
        <p
            class="rounded-2xl border bg-card p-4 text-center text-sm text-muted-foreground shadow-xs"
        >
            Belum ada BAST. Dokumen BAST atas nama Anda akan tampil di sini.
        </p>
    </section>
</div>
