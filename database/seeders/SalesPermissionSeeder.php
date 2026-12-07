<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SalesPermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['sales.allocate', 'sales.cancel', 'sales.discount.approve'] as $name) {
            Permission::findOrCreate($name, 'web');
        }

        Role::findByName('Owner', 'web')->givePermissionTo([
            'sales.allocate', 'sales.cancel', 'sales.discount.approve',
        ]);
        Role::findByName('Showroom Manager', 'web')->givePermissionTo([
            'sales.allocate', 'sales.cancel', 'sales.discount.approve',
        ]);
        Role::findByName('Sales Executive', 'web')->givePermissionTo([
            'sales.allocate',
        ]);
    }
}
