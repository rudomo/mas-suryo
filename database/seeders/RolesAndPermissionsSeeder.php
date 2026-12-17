<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public const PERMISSIONS = [
        'barang.view', 'barang.create', 'barang.update', 'barang.delete',

        'habis_pakai.view', 'habis_pakai.create', 'habis_pakai.update', 'habis_pakai.delete', 'stok.record', 'stok.delete',

        'distribusi.view', 'distribusi.create', 'distribusi.update', 'distribusi.delete', 'distribusi.print',

        'bast.view', 'bast.update', 'bast.close', 'bast.delete_draft', 'bast.print', 'bast.reupload', 'bast.file_log', 'bast.view_own',

        'perangkat_daerah.view', 'perangkat_daerah.create', 'perangkat_daerah.update', 'perangkat_daerah.delete',

        'pic.view', 'pic.delete', 'pic.invite', 'pic.revoke_invite',

        'kode.print', 'kode.manage_format',

        'master.view', 'master.create', 'master.update', 'master.delete',

        'riwayat_kondisi.view',
        'riwayat_perubahan.view',

        'hilang.view', 'hilang.record', 'hilang.update',

        'users.manage', 'roles.manage',
    ];

    public const TEKNISI_PERMISSIONS = [
        'barang.view', 'barang.create', 'barang.update',
        'habis_pakai.view', 'habis_pakai.create', 'habis_pakai.update', 'stok.record',
        'distribusi.view', 'distribusi.create', 'distribusi.update', 'distribusi.delete', 'distribusi.print',
        'bast.view', 'bast.update', 'bast.close', 'bast.delete_draft', 'bast.print', 'bast.reupload',
        'perangkat_daerah.view',
        'pic.view', 'pic.invite', 'pic.revoke_invite',
        'kode.print',
        'master.view', 'master.create', 'master.update',
        'riwayat_kondisi.view',
        'riwayat_perubahan.view',
        'hilang.view', 'hilang.record',
    ];

    public const PIC_PERMISSIONS = ['bast.view_own'];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // Replaced by master.create / master.update / master.delete.
        Permission::where('name', 'master.manage')->delete();

        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->syncPermissions(self::PERMISSIONS);

        $teknisi = Role::firstOrCreate(['name' => 'teknisi', 'guard_name' => 'web']);
        $teknisi->syncPermissions(self::TEKNISI_PERMISSIONS);

        $pic = Role::firstOrCreate(['name' => 'pic', 'guard_name' => 'web']);
        $pic->syncPermissions(self::PIC_PERMISSIONS);

        if ($user = User::first()) {
            $user->assignRole($admin);
        }
    }
}
