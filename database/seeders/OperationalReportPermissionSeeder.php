<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class OperationalReportPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = ['reports.operational.view', 'reports.operational.export'];
        foreach ($permissions as $permission) Permission::findOrCreate($permission, 'web');
        foreach (['Owner', 'Showroom Manager', 'Purchase Manager', 'Service Manager', 'Accountant'] as $roleName) {
            Role::findByName($roleName, 'web')->givePermissionTo($permissions);
        }
        Role::findByName('Sales Executive', 'web')->givePermissionTo(['reports.operational.view']);
        Role::findByName('Store Manager', 'web')->givePermissionTo(['reports.operational.view']);
        Role::findByName('Warranty Executive', 'web')->givePermissionTo(['reports.operational.view']);
    }
}
