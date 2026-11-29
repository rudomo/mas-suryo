import { page } from '@inertiajs/svelte';
import { derived } from 'svelte/store';

type AuthProps = { auth?: { can?: Record<string, boolean> } };

export const can = derived(
    page,
    ($page) => (permission: string): boolean =>
        (($page.props as AuthProps).auth?.can ?? {})[permission] ?? false,
);