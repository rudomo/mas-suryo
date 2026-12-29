import BatteryCharging from '@lucide/svelte/icons/battery-charging';
import Cable from '@lucide/svelte/icons/cable';
import Cctv from '@lucide/svelte/icons/cctv';
import Cpu from '@lucide/svelte/icons/cpu';
import EthernetPort from '@lucide/svelte/icons/ethernet-port';
import HardDrive from '@lucide/svelte/icons/hard-drive';
import Laptop from '@lucide/svelte/icons/laptop';
import Monitor from '@lucide/svelte/icons/monitor';
import Network from '@lucide/svelte/icons/network';
import Package from '@lucide/svelte/icons/package';
import Plug from '@lucide/svelte/icons/plug';
import Printer from '@lucide/svelte/icons/printer';
import RadioTower from '@lucide/svelte/icons/radio-tower';
import Router from '@lucide/svelte/icons/router';
import Server from '@lucide/svelte/icons/server';
import Settings from '@lucide/svelte/icons/settings';
import Shield from '@lucide/svelte/icons/shield';
import Wifi from '@lucide/svelte/icons/wifi';
import Wrench from '@lucide/svelte/icons/wrench';
import Zap from '@lucide/svelte/icons/zap';

export type CategoryIconDef = {
    label: string;
    icon: typeof Server;
    color: string;
};

/**
 * The key is what is stored in kategori_barangs.icon. Never rename or reuse a
 * key; the order only affects how the picker is laid out.
 */
export const CATEGORY_ICONS: Record<string, CategoryIconDef> = {
    router: {
        label: 'Router',
        icon: Router,
        color: 'text-sky-600 dark:text-sky-400',
    },
    switch: {
        label: 'Switch',
        icon: Network,
        color: 'text-indigo-600 dark:text-indigo-400',
    },
    'access-point': {
        label: 'Access Point',
        icon: Wifi,
        color: 'text-teal-600 dark:text-teal-400',
    },
    modem: {
        label: 'Modem / ONT',
        icon: EthernetPort,
        color: 'text-emerald-600 dark:text-emerald-400',
    },
    server: {
        label: 'Server',
        icon: Server,
        color: 'text-violet-600 dark:text-violet-400',
    },
    storage: {
        label: 'Penyimpanan',
        icon: HardDrive,
        color: 'text-slate-600 dark:text-slate-400',
    },
    cpu: {
        label: 'Komputer / CPU',
        icon: Cpu,
        color: 'text-violet-600 dark:text-violet-400',
    },
    laptop: {
        label: 'Laptop',
        icon: Laptop,
        color: 'text-sky-600 dark:text-sky-400',
    },
    monitor: {
        label: 'Monitor',
        icon: Monitor,
        color: 'text-indigo-600 dark:text-indigo-400',
    },
    printer: {
        label: 'Printer',
        icon: Printer,
        color: 'text-slate-600 dark:text-slate-400',
    },
    cctv: {
        label: 'CCTV',
        icon: Cctv,
        color: 'text-rose-600 dark:text-rose-400',
    },
    antenna: {
        label: 'Antena',
        icon: RadioTower,
        color: 'text-teal-600 dark:text-teal-400',
    },
    ups: {
        label: 'UPS',
        icon: BatteryCharging,
        color: 'text-amber-600 dark:text-amber-400',
    },
    electrical: {
        label: 'Kelistrikan',
        icon: Zap,
        color: 'text-amber-600 dark:text-amber-400',
    },
    cable: {
        label: 'Kabel & Fiber',
        icon: Cable,
        color: 'text-sky-600 dark:text-sky-400',
    },
    connector: {
        label: 'Konektor & Adapter',
        icon: Plug,
        color: 'text-indigo-600 dark:text-indigo-400',
    },
    rack: {
        label: 'Aksesoris Rack',
        icon: Settings,
        color: 'text-teal-600 dark:text-teal-400',
    },
    tools: {
        label: 'Alat Kerja',
        icon: Wrench,
        color: 'text-violet-600 dark:text-violet-400',
    },
    security: {
        label: 'Keamanan',
        icon: Shield,
        color: 'text-emerald-600 dark:text-emerald-400',
    },
    package: { label: 'Umum', icon: Package, color: 'text-primary' },
};

export const DEFAULT_ICONS: Record<string, CategoryIconDef> = {
    non_consumable: {
        label: 'Perangkat',
        icon: Server,
        color: 'text-violet-600 dark:text-violet-400',
    },
    consumable: {
        label: 'Barang Habis Pakai',
        icon: Package,
        color: 'text-primary',
    },
};

/** Stored key first; a missing or unknown key falls back to the tipe default. */
export function resolveCategoryIcon(
    icon: string | null | undefined,
    tipe: string,
): CategoryIconDef {
    return (
        (icon ? CATEGORY_ICONS[icon] : undefined) ??
        DEFAULT_ICONS[tipe] ??
        DEFAULT_ICONS.consumable
    );
}
