<script lang="ts">
    import { Form } from "@inertiajs/svelte";
    import { untrack } from "svelte";
    import PicInviteController from "@/actions/App/Http/Controllers/Pic/PicInviteController";
    import InputError from "@/components/InputError.svelte";
    import SearchableSelect from "@/components/SearchableSelect.svelte";
    import { Button } from "@/components/ui/button";
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogHeader,
        DialogTitle,
    } from "@/components/ui/dialog";
    import { Input } from "@/components/ui/input";
    import { Label } from "@/components/ui/label";

    type PdOption = { id: number; nama: string; kode: string | null };

    let {
        open = $bindable(false),
        perangkatDaerahs,
        initialPd = "",
    }: {
        open?: boolean;
        perangkatDaerahs: PdOption[];
        initialPd?: string;
    } = $props();

    let pd = $state(untrack(() => initialPd));

    // Each time the dialog opens, start from the preselected perangkat daerah (if any).
    $effect(() => {
        if (open) {
            pd = initialPd;
        }
    });

    const pdOptions = $derived(
        perangkatDaerahs.map((p) => ({
            value: String(p.id),
            label: p.nama,
            hint: p.kode,
        })),
    );
</script>

<Dialog bind:open>
    <DialogContent class="sm:max-w-lg">
        <DialogHeader>
            <DialogTitle>Buat Undangan PIC</DialogTitle>
            <DialogDescription>
                Pilih perangkat daerah. Data PIC diisi dari akun Kisara ASN
                Ponorogo saat undangan diterima.
            </DialogDescription>
        </DialogHeader>

        <Form
            {...PicInviteController.store.form()}
            class="space-y-4"
            options={{ preserveScroll: true }}
            onSuccess={() => (open = false)}
        >
            {#snippet children({ errors, processing })}
                <div class="grid gap-2">
                    <Label for="invite-pd">Perangkat Daerah</Label>
                    <SearchableSelect
                        id="invite-pd"
                        name="perangkat_daerah_id"
                        bind:value={pd}
                        options={pdOptions}
                        placeholder="Cari perangkat daerah…"
                        required
                    />
                    <InputError message={errors.perangkat_daerah_id} />
                </div>

                <div class="grid gap-2">
                    <Label for="invite-days">Berlaku untuk</Label>
                    <div class="flex items-center gap-2">
                        <Input
                            id="invite-days"
                            name="days"
                            type="number"
                            min={1}
                            max={7}
                            value="3"
                            inputmode="numeric"
                            class="w-24"
                        />
                        <span class="text-sm text-muted-foreground">hari</span>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Minimal 1 hari, maksimal 7 hari.
                    </p>
                    <InputError message={errors.days} />
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        onclick={() => (open = false)}
                    >
                        Batal
                    </Button>
                    <Button
                        type="submit"
                        disabled={processing}
                        data-test="create-invite-button"
                    >
                        Buat Undangan
                    </Button>
                </DialogFooter>
            {/snippet}
        </Form>
    </DialogContent>
</Dialog>
