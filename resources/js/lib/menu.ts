import Database from '@lucide/svelte/icons/database';
import History from '@lucide/svelte/icons/history';
import LayoutGrid from '@lucide/svelte/icons/layout-grid';
import Landmark from '@lucide/svelte/icons/landmark';
import Tags from '@lucide/svelte/icons/tags';
// import Truck from "@lucide/svelte/icons/truck";
import InOut from '@lucide/svelte/icons/arrow-left-right';
import Warehouse from '@lucide/svelte/icons/warehouse';
import ClipboardCheck from '@lucide/svelte/icons/clipboard-check';
import Printer from '@lucide/svelte/icons/printer';
import PackageX from '@lucide/svelte/icons/package-x';
import { dashboard } from '@/routes';
import { index as kategoriIndex } from '@/routes/master/kategori';
import type { NavEntry } from '@/types';
import { index as kondisiIndex } from '@/routes/master/kondisi';
import { index as perangkatIndex } from '@/routes/gudang/perangkat';
import { index as habisPakaiIndex } from '@/routes/gudang/habis_pakai';
import { index as stokMutasiIndex } from '@/routes/log/stok_mutasi';
import { index as perangkatDaerahIndex } from '@/routes/perangkat_daerah';
import { index as printLabelIndex } from '@/routes/master/print_label';
import { index as picIndex } from '@/routes/perangkat_daerah/pic';
import { index as picInviteIndex } from '@/routes/perangkat_daerah/pic_invite';
import { index as terpasangIndex } from '@/routes/distribusi/terpasang';
import { index as bastIndex } from '@/routes/distribusi/bast';
import { index as perangkatHilangIndex } from '@/routes/log/perangkat_hilang';
import { index as kondisiPerangkatIndex } from '@/routes/log/kondisi_perangkat';
import { index as perubahanPerangkatIndex } from '@/routes/log/perubahan_perangkat';

/**
 * Sidebar structure. A group is hidden automatically when none of its items
 * is allowed. Only routes that exist are listed; add each page's item (the
 * commented lines show the planned item and its permission) when it is built.
 */
export const navigation: NavEntry[] = [
    { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
    {
        title: 'Gudang',
        icon: Warehouse,
        items: [
            {
                title: 'Perangkat',
                href: perangkatIndex(),
                permission: 'barang.view',
            },
            {
                title: 'Habis Pakai',
                href: habisPakaiIndex(),
                permission: 'habis_pakai.view',
            },
        ],
    },
    {
        title: 'Distribusi',
        icon: InOut,
        items: [
            {
                title: 'Perangkat Terpasang',
                href: terpasangIndex(),
                permission: 'distribusi.view',
            },
            { title: 'BAST', href: bastIndex(), permission: 'bast.view' },
        ],
    },
    {
        title: 'Perangkat Daerah',
        icon: Landmark,
        items: [
            {
                title: 'Data Perangkat Daerah',
                href: perangkatDaerahIndex(),
                permission: 'perangkat_daerah.view',
            },
            { title: 'Data PIC', href: picIndex(), permission: 'pic.view' },
            {
                title: 'Undangan PIC',
                href: picInviteIndex(),
                permission: 'pic.invite',
            },
        ],
    },
    {
        title: 'Log',
        icon: History,
        items: [
            {
                title: 'Kondisi Perangkat',
                href: kondisiPerangkatIndex(),
                permission: 'riwayat_kondisi.view',
            },
            {
                title: 'Perubahan Perangkat',
                href: perubahanPerangkatIndex(),
                permission: 'riwayat_perubahan.view',
            },
            {
                title: 'Habis Pakai',
                href: stokMutasiIndex(),
                permission: 'habis_pakai.view',
            },
            {
                title: 'Barang Hilang',
                href: perangkatHilangIndex(),
                icon: PackageX,
                permission: 'hilang.view',
            },
        ],
    },
    {
        title: 'Master',
        icon: Database,
        items: [
            {
                title: 'Kategori Barang',
                href: kategoriIndex(),
                icon: Tags,
                permission: 'master.view',
            },
            {
                title: 'Kondisi Barang',
                href: kondisiIndex(),
                icon: ClipboardCheck,
                permission: 'master.view',
            },
            {
                title: 'Cetak Label',
                href: printLabelIndex(),
                icon: Printer,
                permission: 'kode.print',
            },
        ],
    },
];
