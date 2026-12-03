<script module lang="ts">
    export const layout = {
        title: "Konfirmasi PIC",
        description: "Periksa data Anda sebelum menyetujui undangan.",
    };
</script>

<script lang="ts">
    import { Form } from "@inertiajs/svelte";
    import PublicPicInviteController from "@/actions/App/Http/Controllers/Pic/PublicPicInviteController";
    import AppHead from "@/components/AppHead.svelte";
    import InputError from "@/components/InputError.svelte";
    import { Button } from "@/components/ui/button";

    let {
        inviteKey,
        perangkatDaerah,
        akun,
        skpd,
        mismatch,
        pindahDari,
    }: {
        inviteKey: string;
        perangkatDaerah: string;
        akun: {
            name: string;
            email: string;
            nip: string | null;
            jabatan: string | null;
            unit: string | null;
            telp: string | null;
        };
        skpd: string | null;
        mismatch: boolean;
        pindahDari: string[];
    } = $props();
</script>

<AppHead title="Konfirmasi PIC" />

<div class="space-y-5">
    <!-- <div class="space-y-1 rounded-2xl border bg-card p-4 text-sm shadow-xs">
        <p class="text-xs text-muted-foreground">Perangkat Daerah</p>
        <p class="leading-snug font-semibold">{perangkatDaerah}</p>
    </div> -->

    <dl class="space-y-3 rounded-2xl border bg-card p-4 text-sm shadow-xs">
        <div class="flex flex-col gap-0.5">
            <dt class="text-xs text-muted-foreground">Nama</dt>
            <dd class="font-semibold">{akun.name}</dd>
        </div>
        <div class="flex flex-col gap-0.5">
            <dt class="text-xs text-muted-foreground">NIP</dt>
            <dd class="font-mono font-medium">{akun.nip ?? "-"}</dd>
        </div>
        <div class="flex flex-col gap-0.5">
            <dt class="text-xs text-muted-foreground">Jabatan</dt>
            <dd class="font-medium">{akun.jabatan ?? "-"}</dd>
        </div>
        <div class="flex flex-col gap-0.5">
            <dt class="text-xs text-muted-foreground">Perangkat Daerah</dt>
            <dd class="font-medium">{skpd ?? "-"}</dd>
        </div>
        <div class="flex flex-col gap-0.5">
            <dt class="text-xs text-muted-foreground">Unit</dt>
            <dd class="font-medium">{akun.unit ?? "-"}</dd>
        </div>

        <div class="flex flex-col gap-0.5">
            <dt class="text-xs text-muted-foreground">No. Telp / WhatsApp</dt>
            <dd class="font-mono font-medium">{akun.telp ?? "-"}</dd>
        </div>
        <div class="flex flex-col gap-0.5">
            <dt class="text-xs text-muted-foreground">Email</dt>
            <dd class="font-medium break-all">{akun.email}</dd>
        </div>
    </dl>

    {#if mismatch}
        <div
            class="space-y-3 rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm"
        >
            <p class="leading-relaxed font-semibold">
                Perangkat daerah pada akun Kisara Anda berbeda dengan undangan
                ini.
            </p>
            <ol class="list-decimal space-y-2 pl-5 leading-relaxed">
                <li>
                    Jika Anda saat ini memang berada di
                    <span class="font-semibold">{perangkatDaerah}</span>,
                    silakan perbarui data perangkat daerah Anda di
                    <a
                        href="https://simashebat.ponorogo.go.id/login/sso/?next=/master-asn/"
                        target="_blank"
                        class="text-amber-400 font-semibold"
                    >
                        SIMAS-HEBAT
                    </a>, lalu kunjungi halaman ini lagi.
                </li>
                <li>
                    Jika tidak, silakan hubungi petugas Kominfo untuk mengubah
                    data undangan dengan
                    <span class="font-semibold">
                        {skpd ?? "(perangkat daerah akun Kisara Anda)"}
                    </span>.
                </li>
            </ol>
            <Button
                variant="outline"
                class="w-full"
                href={PublicPicInviteController.masuk.url(inviteKey)}
                data-test="invite-reload-button"
            >
                Muat ulang data Kisara
            </Button>
        </div>
    {:else if pindahDari.length > 0}
        <div class="space-y-2 rounded-2xl border bg-card p-4 text-sm shadow-xs">
            <p class="leading-relaxed">
                Anda saat ini tercatat sebagai PIC di perangkat daerah lain.
            </p>
            <ul class="list-disc space-y-1 pl-5 leading-relaxed font-semibold">
                {#each pindahDari as nama (nama)}
                    <li>{nama}</li>
                {/each}
            </ul>
            <p class="leading-relaxed">
                Dengan menekan Setuju, Anda tidak lagi menjadi PIC di perangkat
                daerah tersebut dan datanya dinonaktifkan. Riwayat BAST tetap
                tersimpan.
            </p>
        </div>
    {/if}
    {#if !mismatch}
        <!--  -->
        <div
            class="rounded-2xl border bg-card p-4 text-center text-sm shadow-xs"
        >
            <p class="text-center text-xs leading-relaxed">
                Dengan menekan Setuju, Anda setuju menjadi PIC untuk
                <span class="font-semibold">{perangkatDaerah}</span>. Batal
                bersifat permanen dan undangan tidak dapat dipakai lagi.
            </p>
        </div>
        <!--  -->

        <Form
            {...PublicPicInviteController.setuju.form(inviteKey)}
            class="space-y-4"
        >
            {#snippet children({ errors, processing })}
                <InputError message={errors.setuju} />

                <Button
                    type="submit"
                    class="w-full"
                    disabled={processing || mismatch}
                    data-test="invite-accept-button"
                >
                    Setuju
                </Button>
            {/snippet}
        </Form>

        <Form {...PublicPicInviteController.batal.form(inviteKey)}>
            {#snippet children({ processing })}
                <Button
                    type="submit"
                    variant="outline"
                    class="w-full"
                    disabled={processing}
                    data-test="invite-decline-button"
                >
                    Batal
                </Button>
            {/snippet}
        </Form>
    {/if}
</div>
