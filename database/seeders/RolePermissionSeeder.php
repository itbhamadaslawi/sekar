<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'dashboard.view',

            'pegawai.view',
            'pegawai.create',
            'pegawai.update',
            'pegawai.delete',

            'referensi.view',
            'referensi.manage',

            // KEPEGAWAIAN
            'kepegawaian.view',
            'kepegawaian.create',
            'kepegawaian.update',
            'kepegawaian.delete',

            'laporan.view',

            'users.view',
            'users.create',
            'users.update',
            'users.delete',

            'roles.view',
            'roles.manage',

            'logs.view',

            'pengumuman.view',
            'pengumuman.create',
            'pengumuman.update',
            'pengumuman.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        // SUPERADMIN
        $superadmin = Role::firstOrCreate([
            'name' => 'superadmin',
            'guard_name' => 'web',
        ]);

        $superadmin->syncPermissions($permissions);

        // ADMIN
        $admin = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);

        $admin->syncPermissions([
            'dashboard.view',

            'pegawai.view',
            'pegawai.create',
            'pegawai.update',
            'pegawai.delete',

            'referensi.view',
            'referensi.manage',

            'kepegawaian.view',
            'kepegawaian.create',
            'kepegawaian.update',
            'kepegawaian.delete',

            'laporan.view',

            'users.view',
            'users.create',
            'users.update',

            'logs.view',

            'pengumuman.view',
            'pengumuman.create',
            'pengumuman.update',
            'pengumuman.delete',
        ]);

        // USER
        $user = Role::firstOrCreate([
            'name' => 'user',
            'guard_name' => 'web',
        ]);

        $user->syncPermissions([
            'dashboard.view',
            'pegawai.view',
            'referensi.view',
            'laporan.view',
            'pengumuman.view',
            'kepegawaian.view',
        ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
