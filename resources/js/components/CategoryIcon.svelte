<script lang="ts">
    import BatteryCharging from '@lucide/svelte/icons/battery-charging';
    import Cable from '@lucide/svelte/icons/cable';
    import EthernetPort from '@lucide/svelte/icons/ethernet-port';
    import Network from '@lucide/svelte/icons/network';
    import Package from '@lucide/svelte/icons/package';
    import Plug from '@lucide/svelte/icons/plug';
    import Router from '@lucide/svelte/icons/router';
    import Server from '@lucide/svelte/icons/server';
    import Settings from '@lucide/svelte/icons/settings';
    import Wifi from '@lucide/svelte/icons/wifi';
    import Wrench from '@lucide/svelte/icons/wrench';
    import Zap from '@lucide/svelte/icons/zap';
    import { cn } from '@/lib/utils';

    type IconDef = { icon: typeof Server; color: string };

    let {
        tipe,
        nama,
        class: className = '',
    }: {
        tipe: string;
        nama: string;
        class?: string;
    } = $props();

    // Matched by category name (case-insensitive); anything else gets the default for its tipe.
    const BY_NAME: Record<string, IconDef> = {
        router: { icon: Router, color: 'text-sky-600 dark:text-sky-400' },
        switch: { icon: Network, color: 'text-indigo-600 dark:text-indigo-400' },
        'access point': { icon: Wifi, color: 'text-teal-600 dark:text-teal-400' },
        'modem / ont': {
            icon: EthernetPort,
            color: 'text-emerald-600 dark:text-emerald-400',
        },
        server: { icon: Server, color: 'text-violet-600 dark:text-violet-400' },
        ups: { icon: BatteryCharging, color: 'text-amber-600 dark:text-amber-400' },
        'kabel & fiber': { icon: Cable, color: 'text-sky-600 dark:text-sky-400' },
        'konektor & adapter': {
            icon: Plug,
            color: 'text-indigo-600 dark:text-indigo-400',
        },
        'aksesoris rack': {
            icon: Settings,
            color: 'text-teal-600 dark:text-teal-400',
        },
        kelistrikan: { icon: Zap, color: 'text-amber-600 dark:text-amber-400' },
        'alat kerja & atk': {
            icon: Wrench,
            color: 'text-violet-600 dark:text-violet-400',
        },
    };

    const DEFAULTS: Record<string, IconDef> = {
        non_consumable: {
            icon: Server,
            color: 'text-violet-600 dark:text-violet-400',
        },
        consumable: { icon: Package, color: 'text-primary' },
    };

    const def = $derived(
        BY_NAME[nama.trim().toLowerCase()] ??
            DEFAULTS[tipe] ??
            DEFAULTS.consumable,
    );
    const Icon = $derived(def.icon);
</script>

<div
    class={cn(
        'hidden size-9 shrink-0 items-center justify-center rounded-xl bg-muted md:flex',
        className,
    )}
>
    <Icon class={cn('size-4', def.color)} />
</div>