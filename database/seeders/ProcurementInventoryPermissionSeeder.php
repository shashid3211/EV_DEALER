<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class ProcurementInventoryPermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'procurement.receive', 'procurement.approve',
            'inventory.view', 'inventory.adjust',
            'vehicles.move',
        ] as $name) {
            Permission::findOrCreate($name, 'web');
        }

        Role::findByName('Owner', 'web')->givePermissionTo([
            'procurement.receive', 'procurement.approve', 'inventory.view',
            'inventory.adjust', 'vehicles.move',
        ]);

        Role::findByName('Showroom Manager', 'web')->givePermissionTo([
            'procurement.receive', 'procurement.approve', 'inventory.view',
            'inventory.adjust', 'vehicles.move',
        ]);

        Role::findByName('Store Manager', 'web')->givePermissionTo([
            'procurement.receive', 'inventory.view', 'inventory.adjust', 'vehicles.move',
        ]);
    }
}
