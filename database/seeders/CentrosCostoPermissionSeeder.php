<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CentrosCostoPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permiso = Permission::firstOrCreate([
            'name' => 'centros.costo',
            'guard_name' => 'web',
        ]);

        $roles = ['Administrador_IT', 'Contabilidad'];

        foreach ($roles as $nombreRol) {
            $role = Role::where('name', $nombreRol)->first();

            if ($role) {
                $role->givePermissionTo($permiso);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
