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
    import { Checkbox } from "@/components/ui/checkbox";
    import { Label } from "@/components/ui/label";

    let {
        inviteKey,
        perangkatDaerah,
        akun,
        skpd,
        mismatch,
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
    } = $props();

    let confirmed = $state(false);
</script>

<AppHead title="Konfirmasi PIC" />

<div class="space-y-5">
    <div class="space-y-1 rounded-2xl border bg-card p-4 text-sm shadow-xs">
        <p class="text-xs text-muted-foreground">Perangkat Daerah</p>
        <p class="leading-snug font-semibold">{perangkatDaerah}</p>
    </div>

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
    <p class="text-center text-xs leading-relaxed text-muted-foreground">
        Dengan menekan Setuju, data di atas disimpan sebagai data PIC untuk
        perangkat daerah ini. Batal bersifat permanen dan undangan tidak dapat
        dipakai lagi.
    </p>
    <Form
        {...PublicPicInviteController.setuju.form(inviteKey)}
        class="space-y-4"
    >
        {#snippet children({ errors, processing })}
            {#if mismatch}
                <div
                    class="space-y-3 rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm"
                >
                    <p class="leading-relaxed">
                        {#if skpd}
                            Instansi pada akun Kisara Anda
                            <span class="font-semibold">{skpd}</span>
                            berbeda dengan instansi undangan ini.
                        {:else}
                            Instansi pada akun Kisara Anda tidak diketahui.
                        {/if}
                        Data akun mungkin belum diperbarui setelah mutasi.
                    </p>
                    <div class="flex items-start gap-2.5">
                        <Checkbox
                            id="confirm-pd"
                            name="confirm_pd"
                            bind:checked={confirmed}
                            class="mt-0.5"
                        />
                        <Label for="confirm-pd" class="text-sm font-normal">
                            Saya memang bagian dari {perangkatDaerah}
                        </Label>
                    </div>
                    <InputError message={errors.confirm_pd} />
                </div>
            {/if}

            <InputError message={errors.setuju} />

            <Button
                type="submit"
                class="w-full"
                disabled={processing || (mismatch && !confirmed)}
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
</div>
