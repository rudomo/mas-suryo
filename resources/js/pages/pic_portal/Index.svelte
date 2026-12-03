<script lang="ts">
    import FileText from "@lucide/svelte/icons/file-text";
    import AppHead from "@/components/AppHead.svelte";

    let {
        akun,
        pic,
        mismatch,
        keycloakPd,
    }: {
        akun: { name: string };
        pic: {
            jabatan: string | null;
            perangkat_daerah_nama: string | null;
        } | null;
        mismatch: boolean;
        keycloakPd: string | null;
    } = $props();
</script>

<AppHead title="Portal PIC" />

<div class="space-y-3">
    <section class="rounded-2xl border bg-card p-4 shadow-xs">
        <p class="text-xs text-muted-foreground">Selamat datang,</p>
        <h1 class="mt-0.5 text-lg leading-snug font-semibold">{akun.name}</h1>
        {#if pic}
            <p class="mt-1 text-sm leading-snug text-muted-foreground">
                {pic.jabatan ?? "PIC"} di {pic.perangkat_daerah_nama ?? "-"}
            </p>
            <p
                class="mt-3 border-t pt-3 text-xs leading-relaxed text-muted-foreground"
            >
                Anda masuk sebagai PIC perangkat jaringan Kominfo di
                <span class="font-medium text-foreground">
                    {pic.perangkat_daerah_nama ?? "-"}
                </span>.
            </p>
        {:else}
            <p class="mt-1 text-sm leading-snug text-muted-foreground">
                Anda belum terdaftar sebagai PIC di perangkat daerah mana pun.
            </p>
        {/if}
    </section>

    {#if mismatch}
        <section
            class="space-y-1.5 rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm leading-relaxed shadow-xs"
        >
            <p>
                Sepertinya Anda sudah tidak lagi di
                <span class="font-semibold">
                    {pic?.perangkat_daerah_nama ?? "-"}
                </span>, silakan konfirmasi dengan petugas Kominfo untuk
                melakukan perubahan data.
            </p>
            <p class="text-xs text-muted-foreground">
                Perangkat daerah pada akun Kisara Anda: {keycloakPd ?? "-"}
            </p>
        </section>
    {/if}

    <section class="rounded-2xl border bg-card p-4 shadow-xs">
        <div class="flex items-center gap-2">
            <FileText class="size-4 text-muted-foreground" />
            <h2 class="text-sm font-semibold">Daftar BAST</h2>
        </div>
        <p
            class="mt-3 text-center text-sm leading-relaxed text-muted-foreground"
        >
            Belum ada BAST. Dokumen BAST atas nama Anda akan tampil di sini.
        </p>
    </section>
</div>
