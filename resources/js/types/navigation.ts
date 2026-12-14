import type { LinkComponentBaseProps } from '@inertiajs/core';
import type { Component, SvelteComponent } from 'svelte';

type NavIcon =
    | Component<{ class?: string }>
    | (new (...args: any[]) => SvelteComponent<{ class?: string }>);

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<LinkComponentBaseProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<LinkComponentBaseProps['href']>;
    icon?: NavIcon;
    isActive?: boolean;
    /** Spatie permission required to see this item; omitted = always visible. */
    permission?: string;
};

export type NavGroup = {
    title: string;
    icon?: NavIcon;
    items: NavItem[];
};

export type NavEntry = NavItem | NavGroup;
