<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class WarrantyComponentPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'components.view', 'components.manage', 'components.install', 'components.remove',
            'battery-diagnostics.view', 'battery-diagnostics.create',
            'warranty.claims.view', 'warranty.claims.create', 'warranty.claims.submit',
            'warranty.claims.approve', 'warranty.claims.settle',
            'warranty.policies.view', 'warranty.policies.manage',
        ];
        foreach ($permissions as $permission) Permission::findOrCreate($permission, 'web');

        $grants = [
            'Owner' => $permissions,
            'Showroom Manager' => $permissions,
            'Service Manager' => $permissions,
            'Warranty Executive' => [
                'components.view', 'battery-diagnostics.view', 'battery-diagnostics.create',
                'warranty.claims.view', 'warranty.claims.create', 'warranty.claims.submit',
                'warranty.policies.view',
            ],
            'Technician' => [
                'components.view', 'components.install', 'components.remove',
                'battery-diagnostics.view', 'battery-diagnostics.create',
            ],
        ];
        foreach ($grants as $role => $perms) Role::findByName($role, 'web')->givePermissionTo($perms);
    }
}
