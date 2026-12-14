<script lang="ts">
    import Check from "@lucide/svelte/icons/check";
    import Ellipsis from "@lucide/svelte/icons/ellipsis";
    import Pencil from "@lucide/svelte/icons/pencil";
    import Trash2 from "@lucide/svelte/icons/trash-2";
    import BastEditDialog from "@/components/BastEditDialog.svelte";
    import BastHapusDialog from "@/components/BastHapusDialog.svelte";
    import BastSelesaiTombol from "@/components/BastSelesaiTombol.svelte";
    import { Button } from "@/components/ui/button";
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuItem,
        DropdownMenuTrigger,
    } from "@/components/ui/dropdown-menu";
    import { can } from "@/lib/can";

    type BukanBaik = {
        barang_id: number;
        nama: string;
        serial: string | null;
        kode: string | null;
        kondisi: string | null;
    };

    let {
        bast,
    }: {
        bast: {
            id: number;
            /** Null while a kehilangan letter has no number yet. */
            nomor_bast: string | null;
            tipe: "penyerahan" | "penarikan" | "kehilangan";
            nomor_belum_diisi?: boolean;
            bisa_diubah: boolean;
            bisa_dihapus: boolean;
            bisa_diselesaikan: boolean;
            bukan_baik: BukanBaik[];
            file: unknown | null;
        };
    } = $props();

    let editOpen = $state(false);
    let hapusOpen = $state(false);
    let selesaiOpen = $state(false);

    // Plain name for dialogs while a kehilangan letter has no number.
    const sebutan = $derived(
        bast.nomor_bast ?? "Surat kehilangan (belum bernomor)",
    );

    const tampilSelesai = $derived(can("bast.close") && bast.bisa_diselesaikan);
    const tampilEdit = $derived(can("bast.update") && bast.bisa_diubah);
    const tampilHapus = $derived(can("bast.delete_draft") && bast.bisa_dihapus);
    // A finished BAST has no actions here, so the whole menu is hidden.
    const tampilMenu = $derived(tampilSelesai || tampilEdit || tampilHapus);
</script>

{#if tampilMenu}
    <DropdownMenu>
        <DropdownMenuTrigger>
            {#snippet child({ props })}
                <Button
                    {...props}
                    variant="ghost"
                    size="icon"
                    aria-label="Aksi untuk {sebutan}"
                >
                    <Ellipsis />
                </Button>
            {/snippet}
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="min-w-44 p-2">
            {#if tampilSelesai}
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    onSelect={() => (selesaiOpen = true)}
                >
                    <Check />
                    Selesaikan
                </DropdownMenuItem>
            {/if}
            {#if tampilEdit}
                <DropdownMenuItem
                    class="gap-2.5 rounded-lg px-3 py-2"
                    onSelect={() => (editOpen = true)}
                >
                    <Pencil />
                    Edit Data
                </DropdownMenuItem>
            {/if}
            {#if tampilHapus}
                <DropdownMenuItem
                    variant="destructive"
                    class="gap-2.5 rounded-lg px-3 py-2"
                    onSelect={() => (hapusOpen = true)}
                >
                    <Trash2 />
                    Hapus
                </DropdownMenuItem>
            {/if}
        </DropdownMenuContent>
    </DropdownMenu>
{/if}

<BastSelesaiTombol {bast} bind:open={selesaiOpen} />
{#if tampilEdit}
    <BastEditDialog bind:open={editOpen} bastId={bast.id} />
{/if}
{#if tampilHapus}
    <BastHapusDialog
        bind:open={hapusOpen}
        bast={{
            id: bast.id,
            nomor_bast: sebutan,
            ada_berkas: bast.file !== null,
            tipe: bast.tipe,
        }}
        dariDetail
    />
{/if}
