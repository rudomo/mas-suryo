<script module lang="ts">
    import { edit } from "@/routes/profile";

    export const layout = {
        breadcrumbs: [
            {
                title: "Profile settings",
                href: edit(),
            },
        ],
    };
</script>

<script lang="ts">
    import { page } from "@inertiajs/svelte";
    import AppHead from "@/components/AppHead.svelte";
    import Heading from "@/components/Heading.svelte";

    const user = $derived(page.props.auth.user);

    const rows = $derived([
        { label: "Nama", value: user.name },
        { label: "NIP", value: user.nip },
        { label: "Jabatan", value: user.jabatan },
        { label: "Email", value: user.email },
    ]);

    function text(value: unknown): string {
        return typeof value === "string" && value !== "" ? value : "-";
    }
</script>

<AppHead title="Profile settings" />

<h1 class="sr-only">Profile settings</h1>

<div class="flex flex-col space-y-6">
    <Heading
        variant="small"
        title="Profil"
        description="Data ini diambil dari akun Kisara ASN Ponorogo dan diperbarui setiap kali Anda masuk."
    />

    <dl class="space-y-3 rounded-2xl border bg-card p-4 text-sm shadow-xs">
        {#each rows as row (row.label)}
            <div class="flex flex-col gap-0.5">
                <dt class="text-xs text-muted-foreground">{row.label}</dt>
                <dd class="font-medium break-all">{text(row.value)}</dd>
            </div>
        {/each}
    </dl>
</div>
