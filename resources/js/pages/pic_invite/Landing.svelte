<script module lang="ts">
    export const layout = {
        title: "Undangan PIC",
        description: "",
    };
</script>

<script lang="ts">
    import AppHead from "@/components/AppHead.svelte";
    import PublicPicInviteController from "@/actions/App/Http/Controllers/Pic/PublicPicInviteController";
    import { Button } from "@/components/ui/button";

    type State =
        | "aktif"
        | "kedaluwarsa"
        | "disetujui"
        | "ditolak"
        | "dicabut"
        | "tidak_valid";

    let {
        inviteKey,
        state,
        invite,
        error,
    }: {
        inviteKey: string;
        state: State;
        invite: {
            perangkat_daerah_nama: string;
            creator_name: string | null;
            valid_until: string;
        } | null;
        error: string | null;
    } = $props();

    const MESSAGES: Record<Exclude<State, "aktif">, string> = {
        kedaluwarsa:
            "Undangan ini sudah kedaluwarsa. Minta teknisi untuk menerbitkan ulang undangan.",
        disetujui: "Undangan ini sudah digunakan.",
        ditolak: "Undangan ini sudah digunakan.",
        dicabut: "Undangan ini telah dicabut.",
        tidak_valid:
            "Link undangan tidak valid atau sudah diganti. Minta teknisi untuk mengirim link terbaru.",
    };

    const dateFormat = new Intl.DateTimeFormat("id-ID", {
        dateStyle: "long",
        timeStyle: "short",
    });
</script>

<AppHead title="Undangan PIC" />

{#if state === "aktif" && invite}
    <div class="space-y-5">
        <p class="text-center text-sm text-muted-foreground">
            Anda diundang sebagai Person In Charge (PIC) penanggung jawab
            perangkat jaringan pada instansi berikut:
        </p>

        <dl class="space-y-3 rounded-2xl border bg-card p-4 text-sm shadow-xs">
            <div class="flex flex-col gap-0.5">
                <dt class="text-xs text-muted-foreground">Perangkat Daerah</dt>
                <dd class="leading-snug font-semibold">
                    {invite.perangkat_daerah_nama}
                </dd>
            </div>
            <div class="flex flex-col gap-0.5">
                <dt class="text-xs text-muted-foreground">Diterbitkan oleh</dt>
                <dd class="font-medium">{invite.creator_name ?? "-"}</dd>
            </div>
            <div class="flex flex-col gap-0.5">
                <dt class="text-xs text-muted-foreground">Berlaku hingga</dt>
                <dd class="font-medium">
                    {dateFormat.format(new Date(invite.valid_until))}
                </dd>
            </div>
        </dl>

        {#if error}
            <p
                class="rounded-lg border border-destructive/30 bg-destructive/10 p-3 text-center text-sm text-destructive"
            >
                {error}
            </p>
        {/if}

        <Button
            href={PublicPicInviteController.masuk.url(inviteKey)}
            class="h-auto w-full whitespace-normal py-2.5"
            data-test="invite-login-button"
        >
            Masuk dengan akun Kisara ASN Ponorogo
        </Button>
    </div>
{:else if state !== "aktif"}
    <p class="rounded-2xl border bg-card p-4 text-center text-sm shadow-xs">
        {MESSAGES[state]}
    </p>
{/if}
