import { page } from '@inertiajs/svelte';

/**
 * Whether the signed-in user has the given permission (admin has all of them).
 * Reactive when called inside a template or $derived.
 */
export function can(permission: string): boolean {
    return Boolean(page.props.auth.can[permission]);
}
