<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class VehiculosEdicionLimitadaSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $role = Role::firstOrCreate([
            'name' => 'Vehiculos edicion limitada',
            'guard_name' => 'web',
        ]);

        $permiso = Permission::firstOrCreate([
            'name' => 'vehiculo.index',
            'guard_name' => 'web',
        ]);

        $role->givePermissionTo($permiso);

        foreach (['yurani.nivia@glecolombia.com', 'gustavo.nivia@glecolombia.com'] as $email) {
            $user = User::where('email', $email)->first();

            if ($user) {
                $user->assignRole($role);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
