<script module lang="ts">
    export const layout = {
        title: "Masuk",
        description: "Masuk menggunakan akun Kisara ASN Ponorogo",
    };
</script>

<script lang="ts">
    import { Form } from "@inertiajs/svelte";
    import KeycloakController from "@/actions/App/Http/Controllers/Auth/KeycloakController";
    import AppHead from "@/components/AppHead.svelte";
    import InputError from "@/components/InputError.svelte";
    import PasswordInput from "@/components/PasswordInput.svelte";
    import { Button } from "@/components/ui/button";
    import { Checkbox } from "@/components/ui/checkbox";
    import { Input } from "@/components/ui/input";
    import { Label } from "@/components/ui/label";
    import { Spinner } from "@/components/ui/spinner";
    import { store } from "@/routes/login";

    let {
        passwordLogin = false,
        status = "",
        error = "",
    }: {
        passwordLogin?: boolean;
        status?: string;
        error?: string;
    } = $props();
</script>

<AppHead title="Masuk" />

{#if status}
    <div class="mb-4 text-center text-sm font-medium text-green-600">
        {status}
    </div>
{/if}

{#if error}
    <p
        class="mb-4 rounded-lg border border-destructive/30 bg-destructive/10 p-3 text-center text-sm text-destructive"
    >
        {error}
    </p>
{/if}

<Button
    href={KeycloakController.redirect.url()}
    class="h-auto w-full whitespace-normal py-2.5"
    data-test="kisara-login-button"
>
    Masuk dengan akun Kisara ASN Ponorogo
</Button>

{#if passwordLogin}
    <div class="my-6 flex items-center gap-3 text-xs text-muted-foreground">
        <div class="h-px flex-1 bg-border"></div>
        <span>atau dengan password (mode darurat)</span>
        <div class="h-px flex-1 bg-border"></div>
    </div>

    <Form
        {...store.form()}
        resetOnSuccess={["password"]}
        class="flex flex-col gap-6"
    >
        {#snippet children({ errors, processing })}
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="email">Email</Label>
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        required
                        autocomplete="email"
                        placeholder="email@example.com"
                    />
                    <InputError message={errors.email} />
                </div>

                <div class="grid gap-2">
                    <Label for="password">Password</Label>
                    <PasswordInput
                        id="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="Password"
                    />
                    <InputError message={errors.password} />
                </div>

                <Label for="remember" class="flex items-center space-x-3">
                    <Checkbox id="remember" name="remember" />
                    <span>Ingat saya</span>
                </Label>

                <Button
                    type="submit"
                    variant="outline"
                    class="w-full"
                    disabled={processing}
                    data-test="login-button"
                >
                    {#if processing}<Spinner />{/if}
                    Masuk
                </Button>
            </div>
        {/snippet}
    </Form>
{/if}
